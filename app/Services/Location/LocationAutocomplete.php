<?php

namespace App\Services\Location;

use App\Enums\LocationAutocompleteProvider;
use App\Services\Location\Contracts\LocationAutocompleteProvider as LocationAutocompleteProviderContract;

final readonly class LocationAutocomplete
{
    public function __construct(
        private LocationAutocompleteSettings $settings,
        private PhotonLocationAutocompleteProvider $photon,
        private GooglePlacesLocationAutocompleteProvider $google,
    ) {}

    /**
     * @return array<int, LocationSuggestion>
     */
    public function suggest(string $query): array
    {
        $query = trim($query);

        if (mb_strlen($query) < 2) {
            return [];
        }

        return $this->provider()->suggest($query);
    }

    public function resolve(string $id): ?LocationSuggestion
    {
        $id = trim($id);

        if ($id === '') {
            return null;
        }

        return $this->provider()->resolve($id);
    }

    private function provider(): LocationAutocompleteProviderContract
    {
        return match ($this->settings->provider()) {
            LocationAutocompleteProvider::Photon => $this->photon,
            LocationAutocompleteProvider::Google => $this->google,
        };
    }
}
