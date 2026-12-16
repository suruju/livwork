<?php

namespace App\Services\Payments;

use App\Models\AppointmentPayment;
use Illuminate\Support\Facades\Http;

class FonepayGateway
{
    public function __construct(private FonepayPaymentSettings $settings) {}

    public function isConfigured(): bool
    {
        return $this->settings->isConfigured();
    }

    public function checkoutUrl(AppointmentPayment $payment, string $returnUrl): string
    {
        $prn = 'LR'.$payment->id.now()->format('YmdHis');
        $payment->forceFill(['prn' => $prn])->save();

        return $this->checkoutUrlFor($payment->amount_minor, $payment->currency, $prn, $returnUrl);
    }

    public function checkoutUrlFor(int $amountMinor, string $currency, string $prn, string $returnUrl): string
    {
        $merchantId = (string) $this->settings->merchantId();
        $secretKey = (string) $this->settings->secretKey();

        $amount = number_format($amountMinor / 100, 2, '.', '');
        $datetime = now()->format('YmdHis');

        $signature = md5(implode('', [
            $prn,
            $merchantId,
            'GW',
            $amount,
            $currency,
            $datetime,
            $returnUrl,
            $secretKey,
        ]));

        $parameters = http_build_query([
            'PRN' => $prn,
            'PID' => $merchantId,
            'PMT' => 'GW',
            'AMT' => $amount,
            'CRN' => $currency,
            'DT' => $datetime,
            'RU' => $returnUrl,
            'MD5' => $signature,
        ]);

        $gatewayUrl = $this->settings->gatewayUrl();

        return $gatewayUrl.(str_contains($gatewayUrl, '?') ? '&' : '?').$parameters;
    }

    /**
     * Verify a browser return. The return query is never trusted on its
     * own: confirmation always comes from the server-to-server inquiry.
     *
     * @param  array<string, mixed>  $query
     */
    public function verifyReturn(AppointmentPayment $payment, array $query): bool
    {
        if (! filled($payment->prn)) {
            return false;
        }

        return $this->verifyPrn($payment->prn, $payment->amount_minor, $payment->currency, $query);
    }

    /**
     * Confirm a PRN server-to-server via the configured inquiry endpoint.
     * Fails closed when no inquiry URL is configured — browser-supplied
     * status parameters alone never mark a payment paid.
     *
     * @param  array<string, mixed>  $query
     */
    public function verifyPrn(string $prn, int $expectedAmountMinor, string $expectedCurrency, array $query = []): bool
    {
        if (($query['PRN'] ?? $prn) !== $prn) {
            return false;
        }

        $inquiryUrl = $this->settings->inquiryUrl();

        if (! filled($inquiryUrl)) {
            return false;
        }

        try {
            $response = Http::connectTimeout(3)
                ->timeout(10)
                ->post($inquiryUrl, [
                    'merchant_id' => $this->settings->merchantId(),
                    'prn' => $prn,
                ]);
        } catch (\Throwable) {
            return false;
        }

        if (! $response->successful()) {
            return false;
        }

        $status = strtolower((string) ($response->json('status') ?? $response->json('payment_status') ?? $response->json('PS') ?? ''));

        if (! in_array($status, ['true', 'success', 'completed'], true)) {
            return false;
        }

        $responsePrn = $response->json('prn') ?? $response->json('PRN');

        if (filled($responsePrn) && (string) $responsePrn !== $prn) {
            return false;
        }

        $responseAmount = $response->json('amount') ?? $response->json('AMT');

        if (filled($responseAmount)
            && number_format((float) $responseAmount, 2, '.', '') !== number_format($expectedAmountMinor / 100, 2, '.', '')) {
            return false;
        }

        $responseCurrency = $response->json('currency') ?? $response->json('CRN');

        if (filled($responseCurrency) && (string) $responseCurrency !== $expectedCurrency) {
            return false;
        }

        return true;
    }
}
