<?php

namespace App\Services\Payments;

use App\Models\PlatformSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class FonepayPaymentSettings
{
    private const ENABLED_KEY = 'services.fonepay_payment.enabled';

    private const MERCHANT_ID_KEY = 'services.fonepay_payment.merchant_id';

    private const SECRET_KEY_KEY = 'services.fonepay_payment.secret_key';

    private const GATEWAY_URL_KEY = 'services.fonepay_payment.gateway_url';

    private const INQUIRY_URL_KEY = 'services.fonepay_payment.inquiry_url';

    public function enabled(): bool
    {
        return PlatformSetting::valueFor(self::ENABLED_KEY, '1') === '1';
    }

    public function merchantId(): ?string
    {
        $value = PlatformSetting::valueFor(
            self::MERCHANT_ID_KEY,
            (string) config('livwork.appointment.gateways.fonepay.merchant_id', ''),
        );

        return filled($value) ? trim((string) $value) : null;
    }

    public function secretKey(): ?string
    {
        $encrypted = PlatformSetting::valueFor(self::SECRET_KEY_KEY);

        if (filled($encrypted)) {
            try {
                $secret = Crypt::decryptString((string) $encrypted);

                return $secret !== '' ? $secret : null;
            } catch (DecryptException) {
                return null;
            }
        }

        $envSecret = (string) config('livwork.appointment.gateways.fonepay.secret_key', '');

        return $envSecret !== '' ? $envSecret : null;
    }

    public function hasSecretKey(): bool
    {
        return $this->secretKey() !== null;
    }

    public function gatewayUrl(): string
    {
        $value = PlatformSetting::valueFor(
            self::GATEWAY_URL_KEY,
            (string) config('livwork.appointment.gateways.fonepay.gateway_url', 'https://dfbqat03.fonepay.com/nqf'),
        );

        return rtrim(filled($value) ? (string) $value : 'https://dfbqat03.fonepay.com/nqf', '?&');
    }

    public function inquiryUrl(): ?string
    {
        $value = PlatformSetting::valueFor(
            self::INQUIRY_URL_KEY,
            (string) config('livwork.appointment.gateways.fonepay.inquiry_url', ''),
        );

        return filled($value) ? trim((string) $value) : null;
    }

    public function isConfigured(): bool
    {
        return $this->enabled() && $this->merchantId() !== null && $this->secretKey() !== null;
    }

    public function update(
        bool $enabled,
        ?string $merchantId,
        ?string $secretKey,
        ?string $gatewayUrl,
        ?string $inquiryUrl,
        bool $clearSecret = false,
    ): void {
        DB::transaction(function () use ($enabled, $merchantId, $secretKey, $gatewayUrl, $inquiryUrl, $clearSecret): void {
            PlatformSetting::putValue(self::ENABLED_KEY, $enabled ? '1' : '0');
            PlatformSetting::putValue(self::MERCHANT_ID_KEY, filled($merchantId) ? trim((string) $merchantId) : null);
            PlatformSetting::putValue(self::GATEWAY_URL_KEY, filled($gatewayUrl) ? rtrim(trim((string) $gatewayUrl), '?&') : null);
            PlatformSetting::putValue(self::INQUIRY_URL_KEY, filled($inquiryUrl) ? trim((string) $inquiryUrl) : null);

            if ($clearSecret) {
                PlatformSetting::putValue(self::SECRET_KEY_KEY, null);
            }

            if (filled($secretKey)) {
                PlatformSetting::putValue(self::SECRET_KEY_KEY, Crypt::encryptString(trim((string) $secretKey)));
            }
        });
    }
}
