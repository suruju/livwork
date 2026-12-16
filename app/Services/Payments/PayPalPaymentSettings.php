<?php

namespace App\Services\Payments;

use App\Models\PlatformSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class PayPalPaymentSettings
{
    private const ENABLED_KEY = 'services.paypal_payment.enabled';

    private const CLIENT_ID_KEY = 'services.paypal_payment.client_id';

    private const CLIENT_SECRET_KEY = 'services.paypal_payment.client_secret';

    private const BASE_URL_KEY = 'services.paypal_payment.base_url';

    private const WEBHOOK_ID_KEY = 'services.paypal_payment.webhook_id';

    public function enabled(): bool
    {
        return PlatformSetting::valueFor(self::ENABLED_KEY, '1') === '1';
    }

    public function clientId(): ?string
    {
        $value = PlatformSetting::valueFor(
            self::CLIENT_ID_KEY,
            (string) config('livwork.appointment.gateways.paypal.client_id', ''),
        );

        return filled($value) ? trim((string) $value) : null;
    }

    public function clientSecret(): ?string
    {
        $encrypted = PlatformSetting::valueFor(self::CLIENT_SECRET_KEY);

        if (filled($encrypted)) {
            try {
                $secret = Crypt::decryptString((string) $encrypted);

                return $secret !== '' ? $secret : null;
            } catch (DecryptException) {
                return null;
            }
        }

        $envSecret = (string) config('livwork.appointment.gateways.paypal.client_secret', '');

        return $envSecret !== '' ? $envSecret : null;
    }

    public function hasClientSecret(): bool
    {
        return $this->clientSecret() !== null;
    }

    public function baseUrl(): string
    {
        $value = PlatformSetting::valueFor(
            self::BASE_URL_KEY,
            (string) config('livwork.appointment.gateways.paypal.base_url', 'https://api-m.sandbox.paypal.com'),
        );

        return rtrim(filled($value) ? (string) $value : 'https://api-m.sandbox.paypal.com', '/');
    }

    public function webhookId(): ?string
    {
        $value = PlatformSetting::valueFor(
            self::WEBHOOK_ID_KEY,
            (string) config('livwork.appointment.gateways.paypal.webhook_id', ''),
        );

        return filled($value) ? trim((string) $value) : null;
    }

    public function isConfigured(): bool
    {
        return $this->enabled() && $this->clientId() !== null && $this->clientSecret() !== null;
    }

    public function update(
        bool $enabled,
        ?string $clientId,
        ?string $clientSecret,
        ?string $baseUrl,
        ?string $webhookId,
        bool $clearSecret = false,
    ): void {
        DB::transaction(function () use ($enabled, $clientId, $clientSecret, $baseUrl, $webhookId, $clearSecret): void {
            PlatformSetting::putValue(self::ENABLED_KEY, $enabled ? '1' : '0');
            PlatformSetting::putValue(self::CLIENT_ID_KEY, filled($clientId) ? trim((string) $clientId) : null);
            PlatformSetting::putValue(self::BASE_URL_KEY, filled($baseUrl) ? rtrim(trim((string) $baseUrl), '/') : null);
            PlatformSetting::putValue(self::WEBHOOK_ID_KEY, filled($webhookId) ? trim((string) $webhookId) : null);

            if ($clearSecret) {
                PlatformSetting::putValue(self::CLIENT_SECRET_KEY, null);
            }

            if (filled($clientSecret)) {
                PlatformSetting::putValue(self::CLIENT_SECRET_KEY, Crypt::encryptString(trim((string) $clientSecret)));
            }
        });
    }
}
