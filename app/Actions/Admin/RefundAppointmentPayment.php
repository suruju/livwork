<?php

namespace App\Actions\Admin;

use App\Enums\AppointmentPaymentStatus;
use App\Models\AppointmentPayment;
use App\Models\User;
use App\Notifications\AppointmentRefundedNotification;
use App\Services\Payments\PayPalGateway;
use Illuminate\Support\Str;

class RefundAppointmentPayment
{
    public function __construct(private PayPalGateway $payPal) {}

    /**
     * Refund the refundable portion of a paid appointment deposit.
     *
     * Fail-closed: when no gateway refund can actually be executed (real
     * Fonepay payment without an admin external-confirmation, or a PayPal
     * payment whose gateway is no longer configured) this returns null and
     * nothing is updated — a payment is never marked refunded on the basis
     * of a fabricated reference.
     *
     * Returns the gateway refund reference, or null when the refund could
     * not be processed (nothing is updated then).
     */
    public function handle(AppointmentPayment $payment, ?User $actor = null, bool $externalConfirmation = false): ?string
    {
        abort_unless($payment->isPaid() && $payment->interview_status !== 'hired', 422);

        $reference = $this->refundReference($payment, $externalConfirmation);

        if ($reference === null) {
            return null;
        }

        $payment->update([
            'status' => AppointmentPaymentStatus::RefundedPartial,
            'refund_reference' => $reference,
            'refunded_by' => $actor?->id ?? $payment->refunded_by,
            'refunded_at' => now(),
        ]);

        if ($payment->user) {
            $payment->user->notify(new AppointmentRefundedNotification($payment->refresh()));
        }

        return $reference;
    }

    private function refundReference(AppointmentPayment $payment, bool $externalConfirmation): ?string
    {
        if ($payment->gateway_mode === 'demo') {
            return 'DEMO-REFUND-'.strtoupper(Str::random(10));
        }

        if ($payment->gateway === 'paypal' && filled($payment->capture_reference) && $this->payPal->isConfigured()) {
            try {
                return $this->payPal->refundCapture($payment->capture_reference, $payment->refundable_minor, $payment->currency);
            } catch (\Throwable) {
                return null;
            }
        }

        // Fonepay has no automated refund call here: an admin must confirm
        // money was returned through the Fonepay portal before the payment
        // may be marked refunded. Without that explicit confirmation we
        // fail closed instead of recording a fake reference.
        if ($payment->gateway === 'fonepay' && $externalConfirmation) {
            return 'FONEPAY-MANUAL-'.strtoupper(Str::random(10));
        }

        return null;
    }
}
