<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentPaymentStatus;
use App\Enums\MeetingRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\AppointmentPayment;
use App\Models\MeetingRequest;
use App\Notifications\MeetingAppointmentRequestedMailNotification;
use App\Notifications\MeetingAppointmentRequestedNotification;
use App\Notifications\MeetingRequestStatusNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class MeetingRequestController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $status = in_array($status, ['pending', 'scheduled', 'declined', 'all'], true) ? $status : 'all';

        $meetingRequests = MeetingRequest::query()
            ->with([
                'company.user',
                'requestedBy',
                'vacancy' => fn ($query) => $query->with([
                    'jobMatches' => fn ($matches) => $matches->shortlisted()->with('studentProfile.user'),
                ]),
            ])
            ->when($status !== 'all', fn (Builder $query): Builder => $query->where('status', $status))
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.meeting-requests.index', [
            'meetingRequests' => $meetingRequests,
            'status' => $status,
            'counts' => [
                'all' => MeetingRequest::query()->count(),
                'pending' => MeetingRequest::query()->pending()->count(),
                'scheduled' => MeetingRequest::query()->where('status', MeetingRequestStatus::Scheduled)->count(),
                'declined' => MeetingRequest::query()->where('status', MeetingRequestStatus::Declined)->count(),
            ],
        ]);
    }

    public function show(Request $request, MeetingRequest $meetingRequest): View
    {
        $meetingRequest->load([
            'company.user',
            'requestedBy',
            'vacancy' => fn ($query) => $query->with([
                'jobMatches' => fn ($matches) => $matches->shortlisted()->with(['studentProfile.user'])->orderByDesc('score'),
            ]),
        ]);

        $filter = in_array($request->query('filter'), ['pending', 'notified'], true)
            ? $request->query('filter')
            : 'all';

        $allShortlisted = $meetingRequest->vacancy?->jobMatches ?? collect();

        $notifiedUserIds = DatabaseNotification::query()
            ->where('type', MeetingAppointmentRequestedNotification::class)
            ->where('data->meeting_request_id', $meetingRequest->id)
            ->pluck('notifiable_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $notifiedCount = $allShortlisted->filter(
            fn ($match): bool => $match->studentProfile !== null
                && in_array($match->studentProfile->user_id, $notifiedUserIds, true),
        )->count();

        $rejectedUserIds = DatabaseNotification::query()
            ->where('type', MeetingAppointmentRequestedNotification::class)
            ->where('data->meeting_request_id', $meetingRequest->id)
            ->whereNotNull('data->rejected_at')
            ->pluck('notifiable_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $paidUserIds = AppointmentPayment::query()
            ->where('meeting_request_id', $meetingRequest->id)
            ->where('status', AppointmentPaymentStatus::Paid)
            ->pluck('user_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $paidPayments = AppointmentPayment::query()
            ->where('meeting_request_id', $meetingRequest->id)
            ->where('status', AppointmentPaymentStatus::Paid)
            ->get()
            ->keyBy('user_id');

        $shortlisted = match ($filter) {
            'pending' => $allShortlisted->reject(
                fn ($match): bool => $match->studentProfile !== null
                    && in_array($match->studentProfile->user_id, $notifiedUserIds, true),
            )->values(),
            'notified' => $allShortlisted->filter(
                fn ($match): bool => $match->studentProfile !== null
                    && in_array($match->studentProfile->user_id, $notifiedUserIds, true),
            )->values(),
            default => $allShortlisted,
        };

        return view('admin.meeting-requests.show', [
            'meetingRequest' => $meetingRequest,
            'shortlisted' => $shortlisted,
            'notifiedUserIds' => $notifiedUserIds,
            'rejectedUserIds' => $rejectedUserIds,
            'paidUserIds' => $paidUserIds,
            'paidPayments' => $paidPayments,
            'filter' => $filter,
            'notifiedCount' => $notifiedCount,
            'pendingCount' => $allShortlisted->count() - $notifiedCount,
        ]);
    }

    public function notifyCandidate(Request $request, MeetingRequest $meetingRequest): RedirectResponse
    {
        $data = $request->validate([
            'student_profile_id' => ['required', 'integer', 'exists:student_profiles,id'],
        ]);

        $meetingRequest->loadMissing('vacancy');

        $match = $meetingRequest->vacancy
            ?->jobMatches()
            ->shortlisted()
            ->where('student_profile_id', $data['student_profile_id'])
            ->with('studentProfile.user')
            ->first();

        abort_if($match === null, 404);

        abort_if($meetingRequest->isDeclined(), 403);

        $user = $match->studentProfile->user;

        $alreadyNotified = DatabaseNotification::query()
            ->where('type', MeetingAppointmentRequestedNotification::class)
            ->where('data->meeting_request_id', $meetingRequest->id)
            ->where('notifiable_id', $user->id)
            ->exists();

        if ($alreadyNotified) {
            return back()->with('status', __(':name has already been notified.', ['name' => $user->name]));
        }

        // Bell first: the synchronous database notification must exist at
        // once (duplicate guard + Pending appointments depend on it). The
        // queued mail notification is sent after and can never delay it.
        $user->notify(new MeetingAppointmentRequestedNotification($meetingRequest));
        $user->notify(new MeetingAppointmentRequestedMailNotification($meetingRequest));

        $wasScheduled = $meetingRequest->isScheduled();

        $meetingRequest->update([
            'status' => MeetingRequestStatus::Scheduled,
            'scheduled_at' => $meetingRequest->scheduled_at ?? now(),
        ]);

        if (! $wasScheduled) {
            $this->notifyEmployer($meetingRequest);
        }

        return back()->with('status', __('Appointment request sent to :name.', ['name' => $match->studentProfile->user->name]));
    }

    public function schedule(MeetingRequest $meetingRequest): RedirectResponse
    {
        $wasScheduled = $meetingRequest->isScheduled();

        $meetingRequest->update([
            'status' => MeetingRequestStatus::Scheduled,
            'scheduled_at' => $meetingRequest->scheduled_at ?? now(),
        ]);

        if (! $wasScheduled) {
            $this->notifyEmployer($meetingRequest);
        }

        return back()->with('status', __('Meeting request marked as scheduled.'));
    }

    public function decline(MeetingRequest $meetingRequest): RedirectResponse
    {
        $wasDeclined = $meetingRequest->isDeclined();

        $meetingRequest->update([
            'status' => MeetingRequestStatus::Declined,
            'scheduled_at' => null,
        ]);

        if (! $wasDeclined) {
            $this->notifyEmployer($meetingRequest);
        }

        return back()->with('status', __('Meeting request declined.'));
    }

    public function reopen(MeetingRequest $meetingRequest): RedirectResponse
    {
        $wasPending = $meetingRequest->isPending();

        $meetingRequest->update([
            'status' => MeetingRequestStatus::Pending,
            'scheduled_at' => null,
        ]);

        if (! $wasPending) {
            $this->notifyEmployer($meetingRequest);
        }

        return back()->with('status', __('Meeting request reopened.'));
    }

    private function notifyEmployer(MeetingRequest $meetingRequest): void
    {
        $meetingRequest->loadMissing('company.user');

        if ($employer = $meetingRequest->company?->user) {
            $employer->notify(new MeetingRequestStatusNotification($meetingRequest->refresh()));
        }
    }
}
