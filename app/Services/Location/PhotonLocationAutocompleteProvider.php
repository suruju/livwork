<?php

namespace App\Services\Location;

use App\Services\Location\Contracts\LocationAutocompleteProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class PhotonLocationAutocompleteProvider implements LocationAutocompleteProvider
{
    public function __construct(
        private LocationAutocompleteSettings $settings,
    ) {}

    /**
     * @return array<int, LocationSuggestion>
     */
    public function suggest(string $query): array
    {
        $query = trim($query);

        if ($query === '') {
            return [];
        }

        $baseUrl = rtrim($this->settings->photonUrl(), '/');
        $url = $baseUrl.'/api';

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return [];
        }

        $language = $this->settings->language();
        $limit = $this->settings->limit();
        $cacheKey = 'location:photon:'.hash('sha256', $url.'|'.$language.'|'.$limit.'|'.mb_strtolower($query));

        return Cache::remember(
            $cacheKey,
            now()->addMinutes(10),
            fn (): array => $this->fetchSuggestions($url, $query, $language, $limit),
        );
    }

    public function resolve(string $id): ?LocationSuggestion
    {
        return null;
    }

    /**
     * @return array<int, LocationSuggestion>
     */
    private function fetchSuggestions(string $url, string $query, string $language, int $limit): array
    {
        $parameters = http_build_query([
            'q' => $query,
            'limit' => $limit,
            'lang' => $language,
        ], '', '&', PHP_QUERY_RFC3986);

        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'User-Agent' => (string) config('app.name', 'LivWork').' city autocomplete',
                ])
                ->connectTimeout(2)
                ->timeout($this->settings->timeout())
                ->get($url.'?'.$parameters.'&layer=city&layer=locality');
        } catch (ConnectionException $exception) {
            Log::warning('Photon city autocomplete request failed.', [
                'exception' => $exception->getMessage(),
            ]);

            return [];
        } catch (Throwable $exception) {
            Log::warning('Photon city autocomplete request failed.', [
                'exception' => $exception->getMessage(),
            ]);

            return [];
        }

        if (! $response->successful()) {
            return [];
        }

        $features = $response->json('features');

        if (! is_array($features)) {
            return [];
        }

        $suggestions = [];
        $seenIds = [];

        foreach ($features as $feature) {
            if (! is_array($feature)) {
                continue;
            }

            $properties = $feature['properties'] ?? null;

            if (! is_array($properties)) {
                continue;
            }

            $name = $this->stringValue($properties['name'] ?? null);

            if ($name === null) {
                continue;
            }

            $city = $this->stringValue($properties['city'] ?? null) ?? $name;
            $country = $this->stringValue($properties['country'] ?? null);
            $state = $this->stringValue($properties['state'] ?? null);
            $label = $this->label($name, $state, $country);
            $id = $this->identifier($properties, $label);

            if (isset($seenIds[$id])) {
                continue;
            }

            $seenIds[$id] = true;
            $suggestions[] = new LocationSuggestion($id, $label, $city, $country);

            if (count($suggestions) >= $limit) {
                break;
            }
        }

        return $suggestions;
    }

    private function label(string $name, ?string $state, ?string $country): string
    {
        $parts = [$name];
        $seen = [mb_strtolower($name)];

        foreach ([$state, $country] as $part) {
            if ($part === null) {
                continue;
            }

            $normalized = mb_strtolower($part);

            if (in_array($normalized, $seen, true)) {
                continue;
            }

            $seen[] = $normalized;
            $parts[] = $part;
        }

        return implode(', ', $parts);
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function identifier(array $properties, string $label): string
    {
        $type = $this->stringValue($properties['osm_type'] ?? null);
        $id = $this->stringValue($properties['osm_id'] ?? null);

        if ($type !== null && $id !== null) {
            return $type.':'.$id;
        }

        return hash('sha256', $label);
    }

    private function stringValue(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }
}
