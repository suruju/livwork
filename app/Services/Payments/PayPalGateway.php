<?php

namespace App\Services\Payments;

use App\Models\AppointmentPayment;
use Illuminate\Support\Facades\Http;

class PayPalGateway
{
    public function __construct(private PayPalPaymentSettings $settings) {}

    public function isConfigured(): bool
    {
        return $this->settings->isConfigured();
    }

    /**
     * @return array{id: string, approval_url: string}
     */
    public function createOrder(AppointmentPayment $payment, string $returnUrl, string $cancelUrl): array
    {
        return $this->createOrderFor(
            $payment->amount_minor,
            $payment->currency,
            (string) $payment->id,
            $returnUrl,
            $cancelUrl,
        );
    }

    /**
     * @return array{id: string, approval_url: string}
     */
    public function createOrderFor(int $amountMinor, string $currency, string $referenceId, string $returnUrl, string $cancelUrl): array
    {
        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->withToken($this->accessToken())
            ->post($this->baseUrl().'/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $referenceId,
                    'amount' => [
                        'currency_code' => $currency,
                        'value' => number_format($amountMinor / 100, 2, '.', ''),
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
        return $this->captureFor($orderId, $payment->amount_minor, $payment->currency);
    }

    /**
     * Capture an approved order server-side and verify the captured amount
     * and currency match what we expect. Returns the capture id, or null
     * when the capture is not COMPLETED or does not match.
     */
    public function captureFor(string $orderId, int $expectedAmountMinor, string $expectedCurrency): ?string
    {
        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->withToken($this->accessToken())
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
            || ($amount['currency_code'] ?? null) !== $expectedCurrency
            || ($amount['value'] ?? null) !== number_format($expectedAmountMinor / 100, 2, '.', '')) {
            return null;
        }

        return isset($capture['id']) ? (string) $capture['id'] : '';
    }

    public function refundCapture(string $captureId, int $amountMinor, string $currency): ?string
    {
        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->withToken($this->accessToken())
            ->withHeaders(['PayPal-Request-Id' => 'refund-'.$captureId.'-'.$amountMinor])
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

    /**
     * Verify a PayPal webhook transmission via the verify-webhook-signature
     * API. Fails closed when no webhook id is configured.
     *
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>  $payload
     */
    public function verifyWebhook(array $headers, array $payload): bool
    {
        $webhookId = $this->settings->webhookId();

        if (! filled($webhookId)) {
            return false;
        }

        $transmissionId = $headers['paypal-transmission-id'] ?? null;
        $transmissionTime = $headers['paypal-transmission-time'] ?? null;
        $certUrl = $headers['paypal-cert-url'] ?? null;
        $authAlgo = $headers['paypal-auth-algo'] ?? null;
        $transmissionSig = $headers['paypal-transmission-sig'] ?? null;

        if (! filled($transmissionId) || ! filled($transmissionTime) || ! filled($certUrl) || ! filled($authAlgo) || ! filled($transmissionSig)) {
            return false;
        }

        try {
            $response = Http::connectTimeout(3)
                ->timeout(10)
                ->withToken($this->accessToken())
                ->post($this->baseUrl().'/v1/notifications/verify-webhook-signature', [
                    'auth_algo' => $authAlgo,
                    'cert_url' => $certUrl,
                    'transmission_id' => $transmissionId,
                    'transmission_sig' => $transmissionSig,
                    'transmission_time' => $transmissionTime,
                    'webhook_id' => $webhookId,
                    'webhook_event' => $payload,
                ])
                ->throw()
                ->json();
        } catch (\Throwable) {
            return false;
        }

        return ($response['verification_status'] ?? null) === 'SUCCESS';
    }

    private function accessToken(): string
    {
        return Http::connectTimeout(3)
            ->timeout(10)
            ->asForm()
            ->withBasicAuth((string) $this->settings->clientId(), (string) $this->settings->clientSecret())
            ->post($this->baseUrl().'/v1/oauth2/token', ['grant_type' => 'client_credentials'])
            ->throw()
            ->json('access_token');
    }

    private function baseUrl(): string
    {
        return $this->settings->baseUrl();
    }
}
