<?php

namespace App\Services\Social;

use App\Models\PlatformSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class GoogleLoginSettings
{
    private const ENABLED_KEY = 'services.google_login.enabled';

    private const CLIENT_ID_KEY = 'services.google_login.client_id';

    private const CLIENT_SECRET_KEY = 'services.google_login.client_secret';

    private const REDIRECT_URI_KEY = 'services.google_login.redirect_uri';

    public function enabled(): bool
    {
        $value = PlatformSetting::valueFor(
            self::ENABLED_KEY,
            filter_var(env('GOOGLE_ENABLED', '1'), FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
        );

        return $value === '1';
    }

    public function clientId(): ?string
    {
        $value = PlatformSetting::valueFor(self::CLIENT_ID_KEY, (string) config('services.google.client_id', ''));

        return filled($value) ? (string) $value : null;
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

        $envSecret = (string) config('services.google.client_secret', '');

        return $envSecret !== '' ? $envSecret : null;
    }

    public function hasClientSecret(): bool
    {
        return $this->clientSecret() !== null;
    }

    public function redirectUri(): string
    {
        $configured = PlatformSetting::valueFor(
            self::REDIRECT_URI_KEY,
            (string) (config('services.google.redirect') ?? ''),
        );

        return filled($configured) ? (string) $configured : route('auth.google.callback');
    }

    public function isConfigured(): bool
    {
        return $this->enabled() && $this->clientId() !== null && $this->clientSecret() !== null;
    }

    public function update(bool $enabled, ?string $clientId, ?string $clientSecret, ?string $redirectUri, bool $clearSecret = false): void
    {
        DB::transaction(function () use ($enabled, $clientId, $clientSecret, $redirectUri, $clearSecret): void {
            PlatformSetting::putValue(self::ENABLED_KEY, $enabled ? '1' : '0');
            PlatformSetting::putValue(self::CLIENT_ID_KEY, filled($clientId) ? trim((string) $clientId) : null);
            PlatformSetting::putValue(self::REDIRECT_URI_KEY, filled($redirectUri) ? trim((string) $redirectUri) : null);

            if ($clearSecret) {
                PlatformSetting::putValue(self::CLIENT_SECRET_KEY, null);
            }

            if (filled($clientSecret)) {
                PlatformSetting::putValue(self::CLIENT_SECRET_KEY, Crypt::encryptString(trim((string) $clientSecret)));
            }
        });
    }

    public function applyToConfig(): void
    {
        config([
            'services.google.client_id' => $this->clientId(),
            'services.google.client_secret' => $this->clientSecret(),
            'services.google.redirect' => $this->redirectUri(),
        ]);
    }
}
