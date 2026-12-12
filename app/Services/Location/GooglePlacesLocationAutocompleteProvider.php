<?php

namespace App\Services\Location;

use App\Services\Location\Contracts\LocationAutocompleteProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class GooglePlacesLocationAutocompleteProvider implements LocationAutocompleteProvider
{
    private const AUTOCOMPLETE_URL = 'https://places.googleapis.com/v1/places:autocomplete';

    private const PLACES_URL = 'https://places.googleapis.com/v1/places/';

    public function __construct(
        private LocationAutocompleteSettings $settings,
    ) {}

    /**
     * @return array<int, LocationSuggestion>
     */
    public function suggest(string $query): array
    {
        $query = trim($query);
        $apiKey = $this->settings->googleApiKey();

        if ($query === '' || $apiKey === null) {
            return [];
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'X-Goog-Api-Key' => $apiKey,
                ])
                ->connectTimeout(2)
                ->timeout($this->settings->timeout())
                ->post(self::AUTOCOMPLETE_URL, [
                    'input' => $query,
                    'languageCode' => $this->settings->language(),
                    'includedPrimaryTypes' => ['locality', 'postal_town', 'administrative_area_level_3'],
                ]);
        } catch (ConnectionException $exception) {
            $this->logFailure($exception);

            return [];
        } catch (Throwable $exception) {
            $this->logFailure($exception);

            return [];
        }

        if (! $response->successful()) {
            return [];
        }

        $suggestions = $response->json('suggestions');

        if (! is_array($suggestions)) {
            return [];
        }

        $locations = [];

        foreach ($suggestions as $suggestion) {
            $prediction = is_array($suggestion) ? ($suggestion['placePrediction'] ?? null) : null;

            if (! is_array($prediction)) {
                continue;
            }

            $placeId = $this->stringValue($prediction['placeId'] ?? null);
            $label = $this->stringValue(data_get($prediction, 'text.text'))
                ?? $this->stringValue(data_get($prediction, 'structuredFormat.mainText.text'));

            if ($placeId === null || $label === null) {
                continue;
            }

            $locations[] = new LocationSuggestion($placeId, $label);

            if (count($locations) >= $this->settings->limit()) {
                break;
            }
        }

        return $locations;
    }

    public function resolve(string $id): ?LocationSuggestion
    {
        $id = trim($id);
        $apiKey = $this->settings->googleApiKey();

        if ($id === '' || $apiKey === null) {
            return null;
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'X-Goog-Api-Key' => $apiKey,
                    'X-Goog-FieldMask' => 'addressComponents,displayName',
                ])
                ->connectTimeout(2)
                ->timeout($this->settings->timeout())
                ->get(self::PLACES_URL.rawurlencode($id), [
                    'languageCode' => $this->settings->language(),
                ]);
        } catch (ConnectionException $exception) {
            $this->logFailure($exception);

            return null;
        } catch (Throwable $exception) {
            $this->logFailure($exception);

            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $components = $response->json('addressComponents');
        $components = is_array($components) ? $components : [];
        $city = $this->addressComponent($components, [
            'locality',
            'postal_town',
            'administrative_area_level_3',
            'administrative_area_level_2',
        ]);
        $country = $this->addressComponent($components, ['country']);
        $label = $this->stringValue(data_get($response->json(), 'displayName.text'))
            ?? $city
            ?? $country
            ?? $id;

        return new LocationSuggestion($id, $label, $city, $country);
    }

    /**
     * @param  array<int, mixed>  $components
     * @param  array<int, string>  $types
     */
    private function addressComponent(array $components, array $types): ?string
    {
        foreach ($types as $type) {
            foreach ($components as $component) {
                if (! is_array($component)) {
                    continue;
                }

                $componentTypes = $component['types'] ?? null;

                if (! is_array($componentTypes) || ! in_array($type, $componentTypes, true)) {
                    continue;
                }

                $value = $this->stringValue($component['longText'] ?? null)
                    ?? $this->stringValue($component['shortText'] ?? null);

                if ($value !== null) {
                    return $value;
                }
            }
        }

        return null;
    }

    private function stringValue(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }

    private function logFailure(Throwable $exception): void
    {
        Log::warning('Google Places city autocomplete request failed.', [
            'exception' => $exception->getMessage(),
        ]);
    }
}
