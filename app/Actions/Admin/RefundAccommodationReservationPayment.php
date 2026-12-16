<?php

namespace App\Actions\Admin;

use App\Models\AccommodationReservationPayment;
use App\Services\Payments\PayPalGateway;
use Illuminate\Support\Str;

class RefundAccommodationReservationPayment
{
    public function __construct(private PayPalGateway $payPal) {}

    /**
     * Execute a gateway refund of the given amount and return its
     * reference. Fail-closed like appointment refunds: real PayPal
     * captures refund through the gateway; real Fonepay requires an
     * explicit admin external confirmation; demo payments record a demo
     * reference. Returns null when no refund could be executed (callers
     * must then leave the payment untouched).
     */
    public function refund(AccommodationReservationPayment $payment, int $amountMinor, bool $externalConfirmation = false): ?string
    {
        if ($amountMinor <= 0) {
            return '';
        }

        if ($payment->gateway_mode === 'demo') {
            return 'DEMO-REFUND-'.strtoupper(Str::random(10));
        }

        if ($payment->gateway === 'paypal' && filled($payment->capture_reference) && $this->payPal->isConfigured()) {
            try {
                return $this->payPal->refundCapture($payment->capture_reference, $amountMinor, $payment->currency);
            } catch (\Throwable) {
                return null;
            }
        }

        if ($payment->gateway === 'fonepay' && $externalConfirmation) {
            return 'FONEPAY-MANUAL-'.strtoupper(Str::random(10));
        }

        return null;
    }
}
