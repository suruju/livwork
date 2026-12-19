<?php

namespace App\Http\Controllers\Employer;

use App\Actions\Employer\RequestVacancyMeeting;
use App\Actions\Employer\SelectVacancyPreviewCandidate;
use App\Actions\Employer\ToggleCandidateShortlist;
use App\Actions\Employer\UnlockVacancyCandidates;
use App\Enums\AppointmentPaymentStatus;
use App\Enums\VacancyUnlockStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employer\StoreAppointmentMessageRequest;
use App\Jobs\RefreshVacancyJobMatches;
use App\Models\AppointmentPayment;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use App\Notifications\AppointmentMessageReceivedNotification;
use App\Notifications\AppointmentRescheduledNotification;
use App\Notifications\InterviewStatusUpdatedNotification;
use App\Notifications\MeetingRequestSubmittedNotification;
use App\Services\CandidateAccess\CandidateUnlockPricing;
use App\Services\Payments\FonepayGateway;
use App\Services\Payments\PaymentSettings;
use App\Services\Payments\PayPalGateway;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CandidateController extends Controller
{
    public function index(
        Request $request,
        Vacancy $vacancy,
        SelectVacancyPreviewCandidate $selectPreview,
        CandidateUnlockPricing $pricing,
    ): View {
        $this->ensureOwnership($request, $vacancy);

        $isOpen = $vacancy->isOpen();
        $freePreviewLimit = $pricing->freePreviewLimit();
        $previewMatches = $isOpen ? $selectPreview->handle($vacancy, $freePreviewLimit) : collect();
        $previewProfileIds = $previewMatches->pluck('student_profile_id')->all();
        $qualifiedCount = $vacancy->qualifiedJobMatches()->count();
        $applicantCount = $vacancy->applications()->count();
        $unlock = $vacancy->candidateUnlock()->first();
        $isUnlocked = $isOpen && ($unlock?->isPaid() ?? false);
        $tab = in_array($request->query('tab'), ['shortlisted', 'scheduled'], true)
            ? $request->query('tab')
            : 'all';

        $scheduledPayments = AppointmentPayment::query()
            ->where('vacancy_id', $vacancy->id)
            ->whereIn('status', [
                AppointmentPaymentStatus::Paid,
                AppointmentPaymentStatus::RefundedPartial,
                AppointmentPaymentStatus::Forfeited,
            ])
            ->get()
            ->keyBy('student_profile_id');

        $scheduledProfileIds = $scheduledPayments->keys()->all();

        $candidateMatches = $isOpen
            ? ($tab === 'all' ? $vacancy->qualifiedJobMatches() : $vacancy->jobMatches())
                ->with(['studentProfile.user'])
                ->when($tab === 'shortlisted', fn (Builder $query): Builder => $query->shortlisted())
                ->when($tab === 'scheduled', fn (Builder $query): Builder => $query->whereIn('student_profile_id', $scheduledProfileIds))
                ->orderByDesc('score')
                ->orderBy('student_profile_id')
                ->paginate(10)
                ->withQueryString()
            : null;

        $appliedProfileIds = $candidateMatches === null
            ? []
            : $vacancy->applications()
                ->whereIn('student_profile_id', $candidateMatches->getCollection()->pluck('student_profile_id'))
                ->pluck('student_profile_id')
                ->all();

        $shortlistedProfileIds = $vacancy->jobMatches()
            ->shortlisted()
            ->pluck('student_profile_id')
            ->all();

        $meetingRequest = $isOpen
            ? $vacancy->meetingRequests()->latest('id')->first()
            : null;

        return view('employer.candidates.index', [
            'vacancy' => $vacancy,
            'previewMatches' => $previewMatches,
            'previewProfileIds' => $previewProfileIds,
            'qualifiedCount' => $qualifiedCount,
            'applicantCount' => $applicantCount,
            'remainingCandidateCount' => max(0, $qualifiedCount - count($previewProfileIds)),
            'freePreviewLimit' => $freePreviewLimit,
            'isOpen' => $isOpen,
            'isUnlocked' => $isUnlocked,
            'candidateMatches' => $candidateMatches,
            'appliedProfileIds' => $appliedProfileIds,
            'applicationIdByProfile' => $vacancy->applications()->pluck('id', 'student_profile_id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all(),
            'shortlistedProfileIds' => $shortlistedProfileIds,
            'shortlistedCount' => count($shortlistedProfileIds),
            'scheduledCount' => $scheduledPayments->count(),
            'scheduledPayments' => $scheduledPayments,
            'meetingRequest' => $meetingRequest,
            'tab' => $tab,
            'unlock' => $unlock,
            'priceLabel' => $pricing->priceLabel(),
            'unlockAmountLabel' => $unlock
                ? $pricing->formatAmount($unlock->amount, $unlock->currency).' '.$unlock->currency
                : null,
            'threshold' => (int) config('livwork.matching.recommended_threshold', 40),
        ]);
    }

    public function show(Request $request, Vacancy $vacancy, StudentProfile $studentProfile): View
    {
        $this->ensureOwnership($request, $vacancy);

        abort_unless($vacancy->isOpen(), 403);

        $match = $vacancy->qualifiedJobMatches()
            ->where('student_profile_id', $studentProfile->id)
            ->first();

        abort_if($match === null, 404);

        $isUnlocked = $vacancy->hasPaidCandidateAccess();

        abort_unless(
            $isUnlocked || in_array($studentProfile->id, $vacancy->previewStudentProfileIds(), true),
            404,
        );

        $studentProfile->load(['user', 'experiences', 'educations', 'skills']);

        return view('employer.candidates.show', [
            'vacancy' => $vacancy,
            'studentProfile' => $studentProfile,
            'match' => $match,
            'isUnlocked' => $isUnlocked,
            'isShortlisted' => $match->isShortlisted(),
            'shortlistRemovalLocked' => $match->hasCompletedAppointmentPayment(),
            'application' => $vacancy->applications()
                ->where('student_profile_id', $studentProfile->id)
                ->first(),
        ]);
    }

    public function toggleShortlist(
        Request $request,
        Vacancy $vacancy,
        StudentProfile $studentProfile,
        ToggleCandidateShortlist $toggleCandidateShortlist,
    ): RedirectResponse {
        $this->ensureOwnership($request, $vacancy);

        abort_unless($vacancy->isOpen(), 403);

        $match = $vacancy->qualifiedJobMatches()
            ->where('student_profile_id', $studentProfile->id)
            ->first();

        abort_if($match === null, 404);

        $isUnlocked = $vacancy->hasPaidCandidateAccess();

        abort_unless(
            $isUnlocked || in_array($studentProfile->id, $vacancy->previewStudentProfileIds(), true),
            404,
        );

        $isShortlisted = $toggleCandidateShortlist->handle($match);

        return back()->with(
            'status',
            $isShortlisted
                ? __('Candidate shortlisted.')
                : __('Candidate removed from the shortlist.'),
        );
    }

    public function updateScheduledStatus(
        Request $request,
        Vacancy $vacancy,
        StudentProfile $studentProfile,
    ): RedirectResponse {
        $this->ensureOwnership($request, $vacancy);

        abort_unless($vacancy->isOpen(), 403);

        $data = $request->validate([
            'interview_status' => ['required', 'in:pending,hired,denied'],
        ]);

        $payment = AppointmentPayment::query()
            ->where('vacancy_id', $vacancy->id)
            ->where('student_profile_id', $studentProfile->id)
            ->whereIn('status', [
                AppointmentPaymentStatus::Paid,
                AppointmentPaymentStatus::RefundedPartial,
                AppointmentPaymentStatus::Forfeited,
            ])
            ->first();

        abort_if($payment === null, 404);

        $previousInterviewStatus = $payment->interview_status;

        $payment->update(['interview_status' => $data['interview_status']]);

        // Hired keeps the deposit (forfeited); moving away from hired makes the
        // payment refundable again so the admin can refund from Billing.
        if ($data['interview_status'] === 'hired' && $payment->isPaid()) {
            $payment->update(['status' => AppointmentPaymentStatus::Forfeited]);
        } elseif ($data['interview_status'] !== 'hired' && $payment->status === AppointmentPaymentStatus::Forfeited) {
            $payment->update(['status' => AppointmentPaymentStatus::Paid]);
        }

        if ($data['interview_status'] !== $previousInterviewStatus) {
            $recipients = collect([$payment->user])
                ->merge(User::query()->adminsWithSegment('meeting_requests')->get())
                ->filter()
                ->unique('id')
                ->values();

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new InterviewStatusUpdatedNotification($payment->refresh()));
            }
        }

        return back()->with('status', __('Record updated.'));
    }

    public function reschedule(
        Request $request,
        Vacancy $vacancy,
        StudentProfile $studentProfile,
    ): RedirectResponse {
        $this->ensureOwnership($request, $vacancy);

        abort_unless($vacancy->isOpen(), 403);

        $payment = AppointmentPayment::query()
            ->where('vacancy_id', $vacancy->id)
            ->where('student_profile_id', $studentProfile->id)
            ->whereIn('status', [
                AppointmentPaymentStatus::Paid,
                AppointmentPaymentStatus::Forfeited,
            ])
            ->first();

        abort_if($payment === null || ! $payment->canBeRescheduled(), 404);

        $previousScheduledFor = $payment->scheduled_for;

        $data = $request->validate([
            'scheduled_for' => [
                'required',
                'date',
                'after:now',
                function (string $attribute, mixed $value, Closure $fail) use ($payment): void {
                    if ($payment->scheduled_for === null) {
                        return;
                    }

                    if (Carbon::parse($value)->lessThanOrEqualTo($payment->scheduled_for)) {
                        $fail(__('The new date and time must be after the currently scheduled appointment (:current).', [
                            'current' => $payment->scheduled_for->format('j M Y, H:i'),
                        ]));
                    }
                },
            ],
        ]);

        $payment->update([
            'scheduled_for' => $data['scheduled_for'],
            // Reminders restart against the new time.
            'reminder_two_days_at' => null,
            'reminder_one_day_at' => null,
            'reminder_two_hours_at' => null,
        ]);

        if ($previousScheduledFor !== null) {
            $recipients = collect([$payment->user])
                ->merge(User::query()->adminsWithSegment('meeting_requests')->get())
                ->filter()
                ->unique('id')
                ->values();

            Notification::send(
                $recipients,
                new AppointmentRescheduledNotification($payment->refresh(), $previousScheduledFor),
            );
        }

        return back()->with('status', __('Appointment rescheduled. The job seeker and admin have been notified.'));
    }

    public function requestMeeting(
        Request $request,
        Vacancy $vacancy,
        RequestVacancyMeeting $requestVacancyMeeting,
    ): RedirectResponse {
        $this->ensureOwnership($request, $vacancy);

        abort_unless($vacancy->isOpen(), 403);

        $shortlistedCount = $vacancy->jobMatches()->shortlisted()->count();

        abort_if($shortlistedCount === 0, 422);

        $isNewRequest = $requestVacancyMeeting->handle($vacancy, $request->user());

        if ($isNewRequest) {
            $meetingRequest = $vacancy->meetingRequest()->with(['vacancy', 'company'])->first();
            $admins = User::query()->adminsWithSegment('meeting_requests')->get();

            if ($meetingRequest !== null && $admins->isNotEmpty()) {
                Notification::send($admins, new MeetingRequestSubmittedNotification($meetingRequest));
            }
        }

        return back()->with(
            'status',
            $isNewRequest
                ? __('Meeting request sent to the admin.')
                : __('A meeting request for this vacancy is already with the admin.'),
        );
    }

    public function unlock(
        Request $request,
        Vacancy $vacancy,
        UnlockVacancyCandidates $unlockVacancyCandidates,
        PayPalGateway $payPal,
        FonepayGateway $fonepay,
        PaymentSettings $paymentSettings,
    ): RedirectResponse {
        $this->ensureOwnership($request, $vacancy);

        $existing = $vacancy->candidateUnlock()->first();

        if ($existing?->isPaid()) {
            return to_route('employer.vacancies.candidates.index', $vacancy)
                ->with('status', __('Candidate list is already unlocked.'));
        }

        try {
            if ($payPal->isConfigured()) {
                $unlock = $unlockVacancyCandidates->startPending($vacancy, 'paypal', $paymentSettings->mode());

                $returnUrl = route('employer.vacancies.candidates.unlock.return', [$vacancy, 'paypal']);
                $cancelUrl = route('employer.vacancies.candidates.unlock.cancel', [$vacancy, 'paypal']);
                $order = $payPal->createOrderFor($unlock->amount, $unlock->currency, 'unlock-'.$unlock->id, $returnUrl, $cancelUrl);
                $unlock->update(['gateway_reference' => $order['id']]);

                return redirect()->away($order['approval_url']);
            }

            if ($fonepay->isConfigured()) {
                $unlock = $unlockVacancyCandidates->startPending($vacancy, 'fonepay', $paymentSettings->mode());

                $prn = 'VU'.$unlock->id.now()->format('YmdHis');
                $unlock->update(['prn' => $prn]);

                $returnUrl = route('employer.vacancies.candidates.unlock.return', [$vacancy, 'fonepay']);

                return redirect()->away($fonepay->checkoutUrlFor($unlock->amount, $unlock->currency, $prn, $returnUrl));
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            return back()->withErrors(['candidates' => __('The payment gateway could not start checkout. Please try again. (:message)', ['message' => $exception->getMessage()])]);
        }

        if (! $paymentSettings->allowDemo()) {
            return back()->withErrors(['candidates' => __('Payments are not available right now. Please try again later.')]);
        }

        $unlockVacancyCandidates->handle($vacancy);

        return to_route('employer.vacancies.candidates.index', $vacancy)
            ->with('status', __('Candidate list unlocked. This is a demo payment and no card was charged.'));
    }

    public function unlockReturn(
        Request $request,
        Vacancy $vacancy,
        string $gateway,
        UnlockVacancyCandidates $unlockVacancyCandidates,
        PayPalGateway $payPal,
        FonepayGateway $fonepay,
    ): RedirectResponse {
        $this->ensureOwnership($request, $vacancy);
        abort_unless(in_array($gateway, ['paypal', 'fonepay'], true), 404);

        $unlock = $vacancy->candidateUnlock()->firstOrFail();

        if ($unlock->isPaid()) {
            return to_route('employer.vacancies.candidates.index', $vacancy)
                ->with('status', __('Candidate list unlocked.'));
        }

        abort_unless($unlock->status === VacancyUnlockStatus::Pending, 403);

        if ($gateway === 'paypal') {
            $orderId = $request->query('token');
            $captureId = null;

            if (filled($orderId)) {
                try {
                    $captureId = $payPal->captureFor((string) $orderId, $unlock->amount, $unlock->currency);
                } catch (\Throwable) {
                    $captureId = null;
                }
            }

            if ($captureId === null) {
                return to_route('employer.vacancies.candidates.index', $vacancy)
                    ->withErrors(['candidates' => __('Payment could not be verified. Please try again.')]);
            }

            $unlockVacancyCandidates->completePaid($unlock, $captureId, $captureId);
        } elseif ($unlock->prn !== null && $fonepay->verifyPrn($unlock->prn, $unlock->amount, $unlock->currency, $request->query())) {
            $unlockVacancyCandidates->completePaid($unlock, $unlock->prn);
        } else {
            return to_route('employer.vacancies.candidates.index', $vacancy)
                ->withErrors(['candidates' => __('Payment could not be verified. Please try again.')]);
        }

        return to_route('employer.vacancies.candidates.index', $vacancy)
            ->with('status', __('Candidate list unlocked.'));
    }

    public function unlockCancel(Request $request, Vacancy $vacancy, string $gateway): RedirectResponse
    {
        $this->ensureOwnership($request, $vacancy);
        abort_unless(in_array($gateway, ['paypal', 'fonepay'], true), 404);

        return to_route('employer.vacancies.candidates.index', $vacancy)
            ->with('status', __('Payment cancelled. You can try again when ready.'));
    }

    public function refresh(Request $request, Vacancy $vacancy): RedirectResponse
    {
        $this->ensureOwnership($request, $vacancy);

        abort_unless($vacancy->isOpen(), 403);

        RefreshVacancyJobMatches::dispatchSync($vacancy->id);

        return back()->with('status', __('Qualified candidates refreshed.'));
    }

    public function chat(Request $request, AppointmentPayment $payment): View
    {
        $this->ensureChatAccess($request, $payment);

        $payment->load(['vacancy', 'company', 'studentProfile.user', 'messages.sender']);

        return view('employer.appointments.chat', [
            'payment' => $payment,
            'messages' => $payment->messages,
            'otherPartyName' => $payment->studentProfile?->user?->name ?? __('Candidate'),
            'vacancyTitle' => $payment->vacancy?->title ?? __('the role'),
        ]);
    }

    public function storeMessage(StoreAppointmentMessageRequest $request, AppointmentPayment $payment): RedirectResponse
    {
        $this->ensureChatAccess($request, $payment);

        $message = $payment->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        $payment->loadMissing(['studentProfile.user']);

        if ($student = $payment->studentProfile?->user) {
            $student->notify(new AppointmentMessageReceivedNotification($payment, $message));
        }

        return to_route('employer.appointments.chat', $payment)
            ->with('status', __('Message sent.'));
    }

    private function ensureChatAccess(Request $request, AppointmentPayment $payment): void
    {
        $payment->loadMissing('vacancy.company');

        abort_unless($payment->vacancy?->isOwnedBy($request->user()) ?? false, 404);
        abort_unless($payment->vacancy->isOpen(), 403);
        abort_unless($payment->isScheduled(), 403);
    }

    private function ensureOwnership(Request $request, Vacancy $vacancy): void
    {
        $vacancy->loadMissing('company');

        abort_unless($vacancy->isOwnedBy($request->user()), 404);
    }
}
