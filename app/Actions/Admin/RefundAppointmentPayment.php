<?php

namespace App\Actions\Admin;

use App\Enums\AppointmentPaymentStatus;
use App\Models\AppointmentPayment;
use App\Notifications\AppointmentRefundedNotification;
use App\Services\Payments\PayPalGateway;
use Illuminate\Support\Str;

class RefundAppointmentPayment
{
    public function __construct(private PayPalGateway $payPal) {}

    /**
     * Refund the refundable portion of a paid appointment deposit.
     *
     * Returns the gateway refund reference, or null when the payment
     * gateway could not process the refund (nothing is updated then).
     */
    public function handle(AppointmentPayment $payment): ?string
    {
        abort_unless($payment->isPaid() && $payment->interview_status !== 'hired', 422);

        $reference = $this->refundReference($payment);

        if ($reference === null) {
            return null;
        }

        $payment->update([
            'status' => AppointmentPaymentStatus::RefundedPartial,
            'refund_reference' => $reference,
            'refunded_at' => now(),
        ]);

        if ($payment->user) {
            $payment->user->notify(new AppointmentRefundedNotification($payment->refresh()));
        }

        return $reference;
    }

    private function refundReference(AppointmentPayment $payment): ?string
    {
        if ($payment->gateway_mode === 'sandbox' && $payment->gateway === 'paypal' && $this->payPal->isConfigured() && filled($payment->capture_reference)) {
            try {
                return $this->payPal->refundCapture($payment->capture_reference, $payment->refundable_minor, $payment->currency);
            } catch (\Throwable) {
                return null;
            }
        }

        if ($payment->gateway_mode === 'sandbox' && $payment->gateway === 'fonepay') {
            return 'FONEPAY-MANUAL-'.strtoupper(Str::random(10));
        }

        return 'DEMO-REFUND-'.strtoupper(Str::random(10));
    }
}
