<?php

namespace App\Http\Controllers\Host;

use App\Actions\Host\UpdateHousingInquiryStatus;
use App\Enums\AccommodationReservationStatus;
use App\Enums\HousingInquiryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Host\StoreHousingInquiryMessageRequest;
use App\Http\Requests\Host\UpdateHousingInquiryStatusRequest;
use App\Models\AccommodationReservation;
use App\Models\HousingInquiry;
use App\Notifications\HousingInquiryMessageReceivedNotification;
use App\Notifications\HousingInquiryStatusUpdatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HousingInquiryController extends Controller
{
    public function index(Request $request): View
    {
        $hostProfile = $request->user()->hostProfileOrCreate();

        $baseQuery = HousingInquiry::query()
            ->whereHas('property', fn ($query) => $query->where('host_profile_id', $hostProfile->id));

        $statusCounts = (clone $baseQuery)
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $inquiries = $baseQuery
            ->with(['property.images', 'studentProfile.user'])
            ->latest()
            ->latest('id')
            ->paginate(10);

        $reservedInquiryKeys = AccommodationReservation::query()
            ->where('status', AccommodationReservationStatus::Confirmed->value)
            ->whereDate('check_out', '>=', now()->toDateString())
            ->whereIn('property_id', $inquiries->pluck('property_id'))
            ->whereIn('student_profile_id', $inquiries->pluck('student_profile_id'))
            ->get(['property_id', 'student_profile_id'])
            ->map(fn (AccommodationReservation $reservation): string => $reservation->property_id.'-'.$reservation->student_profile_id)
            ->all();

        return view('host.inquiries.index', [
            'inquiries' => $inquiries,
            'pendingCount' => (int) ($statusCounts[HousingInquiryStatus::Pending->value] ?? 0),
            'reviewingCount' => (int) ($statusCounts[HousingInquiryStatus::Reviewing->value] ?? 0),
            'acceptedCount' => (int) ($statusCounts[HousingInquiryStatus::Accepted->value] ?? 0),
            'totalCount' => (int) $statusCounts->sum(),
            'reservedInquiryKeys' => $reservedInquiryKeys,
        ]);
    }

    public function show(Request $request, HousingInquiry $inquiry): View
    {
        $this->ensureOwnership($request, $inquiry);

        $inquiry->load(['property.hostProfile.user', 'property.images', 'studentProfile.user', 'messages.sender']);
        $this->ensureInitialMessage($inquiry);

        return view('host.inquiries.show', [
            'inquiry' => $inquiry,
            'statuses' => HousingInquiryStatus::hostOptions(),
            'chatOpen' => $request->boolean('chat'),
        ]);
    }

    public function storeMessage(
        StoreHousingInquiryMessageRequest $request,
        HousingInquiry $inquiry,
    ): RedirectResponse {
        $this->ensureOwnership($request, $inquiry);

        $message = $inquiry->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        $inquiry->loadMissing('studentProfile.user');

        if ($student = $inquiry->studentProfile?->user) {
            $student->notify(new HousingInquiryMessageReceivedNotification($inquiry, $message));
        }

        return to_route('host.inquiries.show', ['inquiry' => $inquiry, 'chat' => 1])
            ->with('status', __('Message sent.'));
    }

    public function updateStatus(
        UpdateHousingInquiryStatusRequest $request,
        HousingInquiry $inquiry,
        UpdateHousingInquiryStatus $updateHousingInquiryStatus,
    ): RedirectResponse {
        $this->ensureOwnership($request, $inquiry);

        abort_if($inquiry->status === HousingInquiryStatus::Withdrawn, 403);

        $previousStatus = $inquiry->status;
        $previousResponse = $inquiry->host_response;

        $updateHousingInquiryStatus->handle(
            $inquiry,
            HousingInquiryStatus::from($request->validated('status')),
            $request->validated('host_response'),
        );

        if ($inquiry->status !== $previousStatus || $inquiry->host_response !== $previousResponse) {
            $inquiry->loadMissing('studentProfile.user');

            if ($student = $inquiry->studentProfile?->user) {
                $student->notify(new HousingInquiryStatusUpdatedNotification($inquiry->refresh()));
            }
        }

        return back()->with('status', __('Housing inquiry updated.'));
    }

    private function ensureOwnership(Request $request, HousingInquiry $inquiry): void
    {
        $inquiry->loadMissing('property.hostProfile');

        abort_unless($inquiry->isOwnedByHost($request->user()), 404);
    }

    private function ensureInitialMessage(HousingInquiry $inquiry): void
    {
        $inquiry->loadMissing('messages.sender', 'studentProfile');

        if ($inquiry->messages->isNotEmpty() || blank($inquiry->message)) {
            return;
        }

        $inquiry->messages()->create([
            'sender_id' => $inquiry->studentProfile->user_id,
            'body' => $inquiry->message,
        ]);

        $inquiry->load('messages.sender');
    }
}
