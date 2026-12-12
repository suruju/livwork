<?php

namespace App\Services\Payments;

use App\Models\AppointmentPayment;
use Illuminate\Support\Facades\Http;

class PayPalGateway
{
    public function isConfigured(): bool
    {
        return filled(config('livwork.appointment.gateways.paypal.client_id'))
            && filled(config('livwork.appointment.gateways.paypal.client_secret'));
    }

    /**
     * @return array{id: string, approval_url: string}
     */
    public function createOrder(AppointmentPayment $payment, string $returnUrl, string $cancelUrl): array
    {
        $response = Http::withToken($this->accessToken())
            ->post($this->baseUrl().'/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => (string) $payment->id,
                    'amount' => [
                        'currency_code' => $payment->currency,
                        'value' => number_format($payment->amount_minor / 100, 2, '.', ''),
                    ],
                ]],
                'application_context' => [
                    'return_url' => $returnUrl,
                    'cancel_url' => $cancelUrl,
                ],
            ])
            ->throw()
            ->json();

        $approvalUrl = collect($response['links'] ?? [])
            ->firstWhere('rel', 'approve')['href'] ?? null;

        abort_if($approvalUrl === null, 502, __('PayPal did not return an approval link.'));

        return [
            'id' => (string) ($response['id'] ?? ''),
            'approval_url' => $approvalUrl,
        ];
    }

    public function capture(string $orderId, AppointmentPayment $payment): ?string
    {
        $response = Http::withToken($this->accessToken())
            ->withHeaders(['Prefer' => 'return=representation'])
            ->post($this->baseUrl().'/v2/checkout/orders/'.$orderId.'/capture')
            ->throw()
            ->json();

        if (($response['status'] ?? null) !== 'COMPLETED') {
            return null;
        }

        $capture = $response['purchase_units'][0]['payments']['captures'][0] ?? null;
        $amount = $capture['amount'] ?? null;

        if ($amount === null
            || ($amount['currency_code'] ?? null) !== $payment->currency
            || ($amount['value'] ?? null) !== number_format($payment->amount_minor / 100, 2, '.', '')) {
            return null;
        }

        return isset($capture['id']) ? (string) $capture['id'] : '';
    }

    public function refundCapture(string $captureId, int $amountMinor, string $currency): ?string
    {
        $response = Http::withToken($this->accessToken())
            ->post($this->baseUrl().'/v2/payments/captures/'.$captureId.'/refund', [
                'amount' => [
                    'value' => number_format($amountMinor / 100, 2, '.', ''),
                    'currency_code' => $currency,
                ],
            ])
            ->throw()
            ->json();

        $status = (string) ($response['status'] ?? '');

        return in_array($status, ['COMPLETED', 'PENDING'], true)
            ? (string) ($response['id'] ?? '')
            : null;
    }

    private function accessToken(): string
    {
        $config = config('livwork.appointment.gateways.paypal');

        return Http::asForm()
            ->withBasicAuth($config['client_id'], $config['client_secret'])
            ->post($this->baseUrl().'/v1/oauth2/token', ['grant_type' => 'client_credentials'])
            ->throw()
            ->json('access_token');
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('livwork.appointment.gateways.paypal.base_url'), '/');
    }
}
