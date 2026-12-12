<?php

namespace App\Services\Location;

use App\Enums\LocationAutocompleteProvider;
use App\Models\PlatformSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class LocationAutocompleteSettings
{
    private const PROVIDER_KEY = 'location_autocomplete.provider';

    private const PHOTON_URL_KEY = 'location_autocomplete.photon_url';

    private const GOOGLE_KEY = 'location_autocomplete.google_api_key';

    public function provider(): LocationAutocompleteProvider
    {
        $provider = LocationAutocompleteProvider::tryFrom(
            (string) PlatformSetting::valueFor(
                self::PROVIDER_KEY,
                (string) config('livwork.location_autocomplete.default_provider', 'photon'),
            ),
        );

        return $provider ?? LocationAutocompleteProvider::Photon;
    }

    public function photonUrl(): string
    {
        $url = trim((string) PlatformSetting::valueFor(
            self::PHOTON_URL_KEY,
            (string) config('livwork.location_autocomplete.photon_url', 'https://photon.komoot.io'),
        ));

        return rtrim($url !== '' ? $url : 'https://photon.komoot.io', '/');
    }

    public function language(): string
    {
        $language = trim((string) config('livwork.location_autocomplete.language', 'en'));

        return $language !== '' ? $language : 'en';
    }

    public function limit(): int
    {
        return max(1, min(10, (int) config('livwork.location_autocomplete.limit', 6)));
    }

    public function timeout(): int
    {
        return max(1, min(10, (int) config('livwork.location_autocomplete.timeout', 4)));
    }

    public function googleApiKey(): ?string
    {
        $encryptedKey = PlatformSetting::valueFor(self::GOOGLE_KEY);

        if ($encryptedKey === null || $encryptedKey === '') {
            return null;
        }

        try {
            $key = Crypt::decryptString($encryptedKey);
        } catch (DecryptException) {
            return null;
        }

        return $key !== '' ? $key : null;
    }

    public function hasGoogleApiKey(): bool
    {
        return $this->googleApiKey() !== null;
    }

    public function update(
        LocationAutocompleteProvider $provider,
        ?string $photonUrl,
        ?string $googleApiKey,
        bool $clearGoogleApiKey = false,
    ): void {
        $photonUrl = trim((string) $photonUrl);
        $googleApiKey = trim((string) $googleApiKey);

        DB::transaction(function () use ($provider, $photonUrl, $googleApiKey, $clearGoogleApiKey): void {
            PlatformSetting::putValue(self::PROVIDER_KEY, $provider->value);
            PlatformSetting::putValue(
                self::PHOTON_URL_KEY,
                $photonUrl !== '' ? rtrim($photonUrl, '/') : null,
            );

            if ($clearGoogleApiKey) {
                PlatformSetting::putValue(self::GOOGLE_KEY, null);
            }

            if ($googleApiKey !== '') {
                PlatformSetting::putValue(self::GOOGLE_KEY, Crypt::encryptString($googleApiKey));
            }
        });
    }
}
