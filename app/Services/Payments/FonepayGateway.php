<?php

namespace App\Services\Payments;

use App\Models\AppointmentPayment;
use Illuminate\Support\Facades\Http;

class FonepayGateway
{
    public function isConfigured(): bool
    {
        return filled(config('livwork.appointment.gateways.fonepay.merchant_id'))
            && filled(config('livwork.appointment.gateways.fonepay.secret_key'));
    }

    public function checkoutUrl(AppointmentPayment $payment, string $returnUrl): string
    {
        $config = config('livwork.appointment.gateways.fonepay');

        $prn = 'LR'.$payment->id.now()->format('YmdHis');
        $payment->forceFill(['prn' => $prn])->save();

        $amount = number_format($payment->amount_minor / 100, 2, '.', '');
        $datetime = now()->format('YmdHis');

        // Fonepay signs the concatenated field values plus the merchant secret with MD5.
        $signature = md5(implode('', [
            $prn,
            $config['merchant_id'],
            'GW',
            $amount,
            $payment->currency,
            $datetime,
            $returnUrl,
            $config['secret_key'],
        ]));

        $parameters = http_build_query([
            'PRN' => $prn,
            'PID' => $config['merchant_id'],
            'PMT' => 'GW',
            'AMT' => $amount,
            'CRN' => $payment->currency,
            'DT' => $datetime,
            'RU' => $returnUrl,
            'MD5' => $signature,
        ]);

        $gatewayUrl = rtrim((string) $config['gateway_url'], '?&');

        return $gatewayUrl.(str_contains($gatewayUrl, '?') ? '&' : '?').$parameters;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    public function verifyReturn(AppointmentPayment $payment, array $query): bool
    {
        if (($query['PRN'] ?? null) !== $payment->prn) {
            return false;
        }

        $inquiryUrl = config('livwork.appointment.gateways.fonepay.inquiry_url');

        if (filled($inquiryUrl)) {
            $response = Http::post($inquiryUrl, [
                'merchant_id' => config('livwork.appointment.gateways.fonepay.merchant_id'),
                'prn' => $payment->prn,
            ]);

            if (! $response->successful()) {
                return false;
            }

            $status = strtolower((string) ($response->json('status') ?? $response->json('payment_status') ?? ''));

            return in_array($status, ['true', 'success', 'completed'], true);
        }

        $status = strtolower((string) ($query['payment_status'] ?? $query['PS'] ?? $query['status'] ?? ''));

        return in_array($status, ['true', 'success', 'completed', '1'], true);
    }
}
