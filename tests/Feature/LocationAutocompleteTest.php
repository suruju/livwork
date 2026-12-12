<?php

namespace Tests\Feature;

use App\Enums\LocationAutocompleteProvider;
use App\Models\PlatformSetting;
use App\Services\Location\LocationAutocompleteSettings;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LocationAutocompleteTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    public function test_guest_receives_normalized_photon_city_suggestions(): void
    {
        Http::fake([
            'https://photon.komoot.io/api*' => Http::response([
                'features' => [
                    [
                        'properties' => [
                            'osm_type' => 'N',
                            'osm_id' => 123,
                            'name' => 'Manchester',
                            'city' => 'Manchester',
                            'state' => 'England',
                            'country' => 'United Kingdom',
                        ],
                    ],
                    [
                        'properties' => [
                            'osm_type' => 'N',
                            'osm_id' => 123,
                            'name' => 'Manchester',
                            'city' => 'Manchester',
                            'state' => 'England',
                            'country' => 'United Kingdom',
                        ],
                    ],
                    [
                        'properties' => [
                            'osm_type' => 'R',
                            'osm_id' => 456,
                            'name' => 'Manchester',
                            'city' => 'Manchester',
                            'state' => 'New Hampshire',
                            'country' => 'United States',
                        ],
                    ],
                ],
            ]),
        ]);

        $this->getJson(route('location.autocomplete', ['q' => 'Manchester']))
            ->assertOk()
            ->assertJsonCount(2, 'suggestions')
            ->assertJsonPath('suggestions.0.id', 'N:123')
            ->assertJsonPath('suggestions.0.label', 'Manchester, England, United Kingdom')
            ->assertJsonPath('suggestions.0.city', 'Manchester')
            ->assertJsonPath('suggestions.0.country', 'United Kingdom')
            ->assertJsonPath('suggestions.1.id', 'R:456')
            ->assertJsonPath('suggestions.1.label', 'Manchester, New Hampshire, United States');

        Http::assertSent(function (Request $request): bool {
            return str_starts_with($request->url(), 'https://photon.komoot.io/api?')
                && str_contains($request->url(), 'q=Manchester')
                && str_contains($request->url(), 'limit=6')
                && str_contains($request->url(), 'lang=en')
                && str_contains($request->url(), 'layer=city')
                && str_contains($request->url(), 'layer=locality');
        });
    }

    public function test_photon_autocomplete_uses_the_configured_base_url(): void
    {
        PlatformSetting::putValue('location_autocomplete.photon_url', 'https://photon.example.test/');

        Http::fake([
            'https://photon.example.test/api*' => Http::response([
                'features' => [
                    [
                        'properties' => [
                            'osm_type' => 'N',
                            'osm_id' => 789,
                            'name' => 'Leeds',
                            'country' => 'United Kingdom',
                        ],
                    ],
                ],
            ]),
        ]);

        $this->getJson(route('location.autocomplete', ['q' => 'Leeds']))
            ->assertOk()
            ->assertJsonPath('suggestions.0.label', 'Leeds, United Kingdom');

        Http::assertSent(function (Request $request): bool {
            return str_starts_with($request->url(), 'https://photon.example.test/api?');
        });
    }

    public function test_photon_autocomplete_returns_empty_results_when_the_provider_fails(): void
    {
        Http::fake([
            'https://photon.komoot.io/api*' => Http::response([], 503),
        ]);

        $this->getJson(route('location.autocomplete', ['q' => 'Manchester']))
            ->assertOk()
            ->assertExactJson(['suggestions' => []]);
    }

    public function test_photon_autocomplete_returns_empty_results_when_the_connection_fails(): void
    {
        Http::fake([
            'https://photon.komoot.io/api*' => Http::failedConnection(),
        ]);

        $this->getJson(route('location.autocomplete', ['q' => 'Manchester']))
            ->assertOk()
            ->assertExactJson(['suggestions' => []]);
    }

    public function test_google_provider_searches_and_resolves_cities(): void
    {
        app(LocationAutocompleteSettings::class)->update(
            LocationAutocompleteProvider::Google,
            null,
            'google-test-key',
        );

        Http::fake([
            'https://places.googleapis.com/v1/places:autocomplete' => Http::response([
                'suggestions' => [
                    [
                        'placePrediction' => [
                            'placeId' => 'place-1',
                            'text' => ['text' => 'Manchester, UK'],
                        ],
                    ],
                ],
            ]),
            'https://places.googleapis.com/v1/places/place-1*' => Http::response([
                'displayName' => ['text' => 'Manchester'],
                'addressComponents' => [
                    [
                        'longText' => 'Manchester',
                        'shortText' => 'Manchester',
                        'types' => ['locality', 'political'],
                    ],
                    [
                        'longText' => 'England',
                        'shortText' => 'England',
                        'types' => ['administrative_area_level_1', 'political'],
                    ],
                    [
                        'longText' => 'United Kingdom',
                        'shortText' => 'GB',
                        'types' => ['country', 'political'],
                    ],
                ],
            ]),
        ]);

        $this->getJson(route('location.autocomplete', ['q' => 'Manchester']))
            ->assertOk()
            ->assertJsonPath('suggestions.0.id', 'place-1')
            ->assertJsonPath('suggestions.0.label', 'Manchester, UK');

        $this->getJson(route('location.resolve', ['id' => 'place-1']))
            ->assertOk()
            ->assertJsonPath('location.id', 'place-1')
            ->assertJsonPath('location.label', 'Manchester')
            ->assertJsonPath('location.city', 'Manchester')
            ->assertJsonPath('location.country', 'United Kingdom');

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://places.googleapis.com/v1/places:autocomplete'
                && $request->method() === 'POST'
                && $request->hasHeader('X-Goog-Api-Key', 'google-test-key')
                && ($request->data()['input'] ?? null) === 'Manchester'
                && ($request->data()['languageCode'] ?? null) === 'en';
        });

        Http::assertSent(function (Request $request): bool {
            return str_starts_with($request->url(), 'https://places.googleapis.com/v1/places/place-1?')
                && $request->method() === 'GET'
                && $request->hasHeader('X-Goog-Api-Key', 'google-test-key')
                && $request->hasHeader('X-Goog-FieldMask', 'addressComponents,displayName')
                && str_contains($request->url(), 'languageCode=en');
        });
    }

    public function test_google_provider_returns_empty_results_without_an_api_key(): void
    {
        PlatformSetting::putValue('location_autocomplete.provider', 'google');

        $this->getJson(route('location.autocomplete', ['q' => 'Manchester']))
            ->assertOk()
            ->assertExactJson(['suggestions' => []]);

        Http::assertNothingSent();
    }

    public function test_autocomplete_requests_are_validated(): void
    {
        $this->getJson(route('location.autocomplete', ['q' => 'a']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');

        $this->getJson(route('location.autocomplete'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');

        $this->getJson(route('location.resolve'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('id');
    }

    public function test_autocomplete_requests_are_rate_limited(): void
    {
        Http::fake([
            'https://photon.komoot.io/api*' => Http::response(['features' => []]),
        ]);

        for ($request = 1; $request <= 60; $request++) {
            $this->getJson(route('location.autocomplete', ['q' => 'Manchester']))
                ->assertOk();
        }

        $this->getJson(route('location.autocomplete', ['q' => 'Manchester']))
            ->assertTooManyRequests();
    }
}
