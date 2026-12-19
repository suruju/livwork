<?php

namespace App\Http\Controllers\Student;

use App\Actions\Student\CompleteAppointmentPayment;
use App\Actions\Student\CreateAppointmentPayment;
use App\Enums\AppointmentPaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreAppointmentMessageRequest;
use App\Models\AppointmentPayment;
use App\Models\MeetingRequest;
use App\Models\User;
use App\Notifications\AppointmentMessageReceivedNotification;
use App\Notifications\AppointmentRejectedNotification;
use App\Notifications\AppointmentReminderNotification;
use App\Notifications\AppointmentRescheduledNotification;
use App\Notifications\MeetingAppointmentRequestedNotification;
use App\Services\Payments\AppointmentDepositPricing;
use App\Services\Payments\FonepayGateway;
use App\Services\Payments\PaymentSettings;
use App\Services\Payments\PayPalGateway;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function __construct(
        private PayPalGateway $payPal,
        private FonepayGateway $fonepay,
        private CreateAppointmentPayment $createPayment,
        private AppointmentDepositPricing $appointmentPricing,
        private PaymentSettings $paymentSettings,
        private CompleteAppointmentPayment $completePayment,
    ) {}

    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->notifications()
            ->where('type', MeetingAppointmentRequestedNotification::class)
            ->latest()
            ->paginate(20);

        $meetingRequestIds = $notifications->getCollection()
            ->pluck('data.meeting_request_id')
            ->filter()
            ->unique()
            ->all();

        $meetingRequests = MeetingRequest::query()
            ->with(['company', 'vacancy'])
            ->whereIn('id', $meetingRequestIds)
            ->get()
            ->keyBy('id');

        $bookings = AppointmentPayment::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('notification_id', $notifications->getCollection()->pluck('id'))
            ->get()
            ->keyBy('notification_id');

        $appointments = $notifications->getCollection()->map(
            fn ($notification): array => [
                'notification' => $notification,
                'meetingRequest' => $meetingRequests->get($notification->data['meeting_request_id'] ?? null),
                'booking' => $bookings->get($notification->id),
                'rejectedAt' => filled($notification->data['rejected_at'] ?? null)
                    ? Carbon::parse($notification->data['rejected_at'])
                    : null,
                'rejectionReason' => $notification->data['rejection_reason'] ?? null,
            ],
        );

        return view('student.appointments.index', [
            'appointments' => $appointments,
            'paginator' => $notifications,
            'reminders' => $request->user()
                ->notifications()
                ->whereIn('type', [AppointmentReminderNotification::class, AppointmentRescheduledNotification::class])
                ->latest()
                ->limit(10)
                ->get(),
            'pendingCount' => $request->user()
                ->unreadNotifications()
                ->where('type', MeetingAppointmentRequestedNotification::class)
                ->count(),
        ]);
    }

    public function scheduled(Request $request): View
    {
        $payments = AppointmentPayment::query()
            ->with(['vacancy.company', 'company'])
            ->where('user_id', $request->user()->id)
            ->scheduled()
            ->latest('scheduled_for')
            ->latest('id')
            ->paginate(10);

        return view('student.appointments.scheduled', [
            'payments' => $payments,
        ]);
    }

    public function schedule(Request $request, string $notification): View|RedirectResponse
    {
        $matched = $this->findNotification($request, $notification);
        $meetingRequest = $this->meetingRequestFor($matched);

        $booking = AppointmentPayment::query()
            ->where('notification_id', $matched->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if ($booking?->isPaid()) {
            return redirect()->route('student.appointments.index')
                ->with('status', __('This appointment is already scheduled.'));
        }

        if ($this->isRejected($matched)) {
            return redirect()->route('student.appointments.index')
                ->with('status', __('You have rejected this appointment.'));
        }

        return view('student.appointments.schedule', [
            'notification' => $matched,
            'meetingRequest' => $meetingRequest,
            'booking' => $booking,
            'amountMinor' => $this->appointmentPricing->amountMinor(),
            'refundableMinor' => $this->appointmentPricing->refundableMinor(),
            'currency' => $this->appointmentPricing->currency(),
            'paypalConfigured' => $this->payPal->isConfigured(),
            'fonepayConfigured' => $this->fonepay->isConfigured(),
        ]);
    }

    public function pay(Request $request, string $notification): RedirectResponse
    {
        $data = $request->validate([
            'gateway' => ['required', 'in:paypal,fonepay'],
            'scheduled_for' => ['required', 'date', 'after:now'],
            'agreed' => ['required', 'accepted'],
        ], [
            'agreed.accepted' => __('Please agree to the appointment terms before paying.'),
        ]);

        $matched = $this->findNotification($request, $notification);
        $meetingRequest = $this->meetingRequestFor($matched);

        if ($this->isRejected($matched)) {
            return redirect()->route('student.appointments.index')
                ->with('status', __('You have rejected this appointment.'));
        }

        $gatewayConfigured = $data['gateway'] === 'paypal'
            ? $this->payPal->isConfigured()
            : $this->fonepay->isConfigured();

        if (! $gatewayConfigured && ! $this->paymentSettings->allowDemo()) {
            return redirect()->route('student.appointments.schedule', $matched->id)
                ->withErrors(['gateway' => __('Payments are not available right now. Please try again later.')]);
        }

        try {
            $payment = $this->createPayment->handle(
                $request->user(),
                $matched,
                $meetingRequest,
                $data['gateway'],
                $gatewayConfigured ? $this->paymentSettings->mode() : 'demo',
                Carbon::parse($data['scheduled_for']),
            );
        } catch (\Throwable) {
            return redirect()->route('student.appointments.index')
                ->with('status', __('This appointment is already scheduled.'));
        }

        $returnUrl = route('student.appointments.payments.return', [$payment, $data['gateway']]);
        $cancelUrl = route('student.appointments.payments.cancel', [$payment, $data['gateway']]);

        try {
            if ($data['gateway'] === 'paypal' && $gatewayConfigured) {
                $order = $this->payPal->createOrder($payment, $returnUrl, $cancelUrl);
                $payment->update(['gateway_reference' => $order['id']]);

                return redirect()->away($order['approval_url']);
            }

            if ($data['gateway'] === 'fonepay' && $gatewayConfigured) {
                return redirect()->away($this->fonepay->checkoutUrl($payment, $returnUrl));
            }
        } catch (\Throwable $exception) {
            return redirect()->route('student.appointments.schedule', $matched->id)
                ->withErrors(['gateway' => __('The payment gateway could not start checkout. Please try again. (:message)', ['message' => $exception->getMessage()])]);
        }

        return redirect()->route('student.appointments.payments.demo', $payment);
    }

    public function decline(Request $request, string $notification): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $matched = $this->findNotification($request, $notification);
        $meetingRequest = $this->meetingRequestFor($matched);

        $booking = AppointmentPayment::query()
            ->where('notification_id', $matched->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if ($booking?->isPaid()) {
            return redirect()->route('student.appointments.index')
                ->with('status', __('This appointment is already scheduled.'));
        }

        if ($this->isRejected($matched)) {
            return redirect()->route('student.appointments.index')
                ->with('status', __('You have already rejected this appointment.'));
        }

        $reason = filled($data['reason'] ?? null) ? trim((string) $data['reason']) : null;

        $matched->data = [
            ...$matched->data,
            'rejected_at' => now()->toIso8601String(),
            'rejection_reason' => $reason,
        ];
        $matched->save();
        $matched->markAsRead();

        if ($booking?->isPending()) {
            $booking->update(['status' => AppointmentPaymentStatus::Cancelled]);
        }

        $meetingRequest->loadMissing(['vacancy', 'company.user']);

        $recipients = collect([$meetingRequest->company?->user])
            ->merge(User::query()->adminsWithSegment('meeting_requests')->get())
            ->filter()
            ->unique('id')
            ->values();

        if ($recipients->isNotEmpty()) {
            Notification::send(
                $recipients,
                new AppointmentRejectedNotification($meetingRequest, $request->user(), $reason),
            );
        }

        return redirect()->route('student.appointments.index')
            ->with('status', __('Appointment rejected. The employer and admin have been notified.'));
    }

    public function demo(Request $request, AppointmentPayment $payment): View|RedirectResponse
    {
        $this->ensureOwned($request, $payment);
        $this->ensureDemoPayment($payment);

        if ($this->paymentWasRejected($request, $payment)) {
            return redirect()->route('student.appointments.index')
                ->with('status', __('You have rejected this appointment.'));
        }

        abort_unless($payment->isPending(), 403);

        return view('student.appointments.demo', [
            'payment' => $payment->load(['company', 'vacancy']),
        ]);
    }

    public function demoApprove(Request $request, AppointmentPayment $payment): RedirectResponse
    {
        $this->ensureOwned($request, $payment);
        $this->ensureDemoPayment($payment);

        if ($this->paymentWasRejected($request, $payment)) {
            return redirect()->route('student.appointments.index')
                ->with('status', __('You have rejected this appointment.'));
        }

        abort_unless($payment->isPending(), 403);

        $this->markPaid($payment, 'DEMO-'.strtoupper(Str::random(10)));

        return redirect()->route('student.appointments.index')
            ->with('status', __('Appointment scheduled for :date.', ['date' => $payment->scheduled_for?->format('j M Y, H:i')]));
    }

    public function paymentReturn(Request $request, AppointmentPayment $payment, string $gateway): RedirectResponse
    {
        $this->ensureOwned($request, $payment);
        abort_unless(in_array($gateway, ['paypal', 'fonepay'], true), 404);

        if ($payment->isPaid()) {
            return $this->redirectScheduled();
        }

        if ($this->paymentWasRejected($request, $payment)) {
            return redirect()->route('student.appointments.index')
                ->with('status', __('You have rejected this appointment.'));
        }

        abort_unless($payment->isPending(), 403);

        if ($gateway === 'paypal') {
            $captureId = $this->completePayPal($request, $payment);

            if ($captureId === null) {
                return redirect()->route('student.appointments.schedule', $payment->notification_id)
                    ->withErrors(['gateway' => __('Payment could not be verified. Please try again.')]);
            }

            $this->markPaid($payment, $request->query('token'), $captureId);
        } elseif ($this->fonepay->verifyReturn($payment, $request->query())) {
            $this->markPaid($payment, $payment->prn);
        } else {
            return redirect()->route('student.appointments.schedule', $payment->notification_id)
                ->withErrors(['gateway' => __('Payment could not be verified. Please try again.')]);
        }

        return $this->redirectScheduled($payment);
    }

    public function paymentCancel(Request $request, AppointmentPayment $payment, string $gateway): RedirectResponse
    {
        $this->ensureOwned($request, $payment);
        abort_unless(in_array($gateway, ['paypal', 'fonepay'], true), 404);

        if ($payment->isPending()) {
            $payment->update(['status' => AppointmentPaymentStatus::Cancelled]);
        }

        return redirect()->route('student.appointments.schedule', $payment->notification_id)
            ->with('status', __('Payment cancelled. You can try again when ready.'));
    }

    public function chat(Request $request, AppointmentPayment $payment): View
    {
        $this->ensureChatAccess($request, $payment);

        $payment->load(['vacancy', 'company', 'studentProfile.user', 'messages.sender']);

        return view('student.appointments.chat', [
            'payment' => $payment,
            'messages' => $payment->messages,
            'otherPartyName' => $payment->company?->name ?? __('Employer'),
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

        $payment->loadMissing('company.user');

        if ($employer = $payment->company?->user) {
            $employer->notify(new AppointmentMessageReceivedNotification($payment, $message));
        }

        return to_route('student.appointments.chat', $payment)
            ->with('status', __('Message sent.'));
    }

    private function ensureChatAccess(Request $request, AppointmentPayment $payment): void
    {
        abort_unless($payment->user_id === $request->user()->id, 404);
        abort_unless($payment->isScheduled(), 403);
    }

    private function completePayPal(Request $request, AppointmentPayment $payment): ?string
    {
        $orderId = $request->query('token');

        if (! filled($orderId)) {
            return null;
        }

        try {
            return $this->payPal->capture((string) $orderId, $payment);
        } catch (\Throwable) {
            return null;
        }
    }

    private function markPaid(AppointmentPayment $payment, ?string $reference, ?string $captureReference = null): void
    {
        $this->completePayment->handle($payment, $reference, $captureReference);
    }

    /**
     * Demo approval may only ever complete a payment that was created in
     * demo mode, and only while demo payments are allowed. This closes the
     * self-approval bypass for sandbox/live pending payments.
     */
    private function ensureDemoPayment(AppointmentPayment $payment): void
    {
        abort_unless($payment->gateway_mode === 'demo' && $this->paymentSettings->allowDemo(), 403);
    }

    private function redirectScheduled(?AppointmentPayment $payment = null): RedirectResponse
    {
        $date = $payment?->scheduled_for;

        return redirect()->route('student.appointments.index')
            ->with('status', $date
                ? __('Appointment scheduled for :date.', ['date' => $date->format('j M Y, H:i')])
                : __('Appointment scheduled.'));
    }

    private function isRejected(DatabaseNotification $notification): bool
    {
        return filled($notification->data['rejected_at'] ?? null);
    }

    private function paymentWasRejected(Request $request, AppointmentPayment $payment): bool
    {
        $notification = $request->user()
            ->notifications()
            ->where('id', $payment->notification_id)
            ->first();

        return $notification !== null && $this->isRejected($notification);
    }

    private function findNotification(Request $request, string $notification): DatabaseNotification
    {
        $matched = $request->user()
            ->notifications()
            ->where('type', MeetingAppointmentRequestedNotification::class)
            ->find($notification);

        abort_if($matched === null, 404);

        return $matched;
    }

    private function meetingRequestFor(DatabaseNotification $notification): MeetingRequest
    {
        $meetingRequest = MeetingRequest::query()
            ->with(['company', 'vacancy'])
            ->find($notification->data['meeting_request_id'] ?? null);

        abort_if($meetingRequest === null, 404);

        return $meetingRequest;
    }

    private function ensureOwned(Request $request, AppointmentPayment $payment): void
    {
        abort_unless($payment->user_id === $request->user()->id, 404);
    }
}
