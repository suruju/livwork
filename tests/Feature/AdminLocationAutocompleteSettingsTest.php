<?php

namespace Tests\Feature;

use App\Enums\LocationAutocompleteProvider;
use App\Enums\UserRole;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\Location\LocationAutocompleteSettings;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class AdminLocationAutocompleteSettingsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_view_city_autocomplete_settings(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('City autocomplete')
            ->assertSee('Photon (OpenStreetMap)')
            ->assertSee('Google Places')
            ->assertSee('Save autocomplete settings');
    }

    public function test_non_admin_cannot_update_city_autocomplete_settings(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->put(route('admin.settings.location-autocomplete.update'), [
                'provider' => 'photon',
                'photon_url' => 'https://photon.example.test',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('platform_settings', 0);
    }

    public function test_admin_can_save_photon_provider_settings(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.location-autocomplete.update'), [
                'provider' => 'photon',
                'photon_url' => 'https://photon.example.test/',
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status', 'Location autocomplete settings updated.');

        $this->assertDatabaseHas('platform_settings', [
            'name' => 'location_autocomplete.provider',
            'value' => 'photon',
        ]);
        $this->assertDatabaseHas('platform_settings', [
            'name' => 'location_autocomplete.photon_url',
            'value' => 'https://photon.example.test',
        ]);
    }

    public function test_admin_can_save_an_encrypted_google_key_and_blank_input_preserves_it(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.location-autocomplete.update'), [
                'provider' => 'google',
                'photon_url' => 'https://photon.komoot.io',
                'google_api_key' => 'google-secret-key',
            ])
            ->assertRedirect(route('admin.settings.edit'));

        $storedKey = PlatformSetting::valueFor('location_autocomplete.google_api_key');

        $this->assertNotNull($storedKey);
        $this->assertNotSame('google-secret-key', $storedKey);
        $this->assertSame('google-secret-key', Crypt::decryptString($storedKey));
        $this->assertSame('google-secret-key', app(LocationAutocompleteSettings::class)->googleApiKey());

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.location-autocomplete.update'), [
                'provider' => 'google',
                'photon_url' => 'https://photon.komoot.io',
                'google_api_key' => '',
            ])
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('google-secret-key', app(LocationAutocompleteSettings::class)->googleApiKey());
    }

    public function test_admin_can_clear_the_saved_google_key(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        app(LocationAutocompleteSettings::class)->update(
            LocationAutocompleteProvider::Google,
            null,
            'google-secret-key',
        );

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.location-autocomplete.update'), [
                'provider' => 'photon',
                'photon_url' => 'https://photon.komoot.io',
                'clear_google_api_key' => '1',
            ])
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertFalse(app(LocationAutocompleteSettings::class)->hasGoogleApiKey());
    }

    public function test_google_provider_requires_a_key_when_none_is_saved(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.location-autocomplete.update'), [
                'provider' => 'google',
                'photon_url' => 'https://photon.komoot.io',
                'google_api_key' => '',
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasErrors('google_api_key');

        $this->assertDatabaseCount('platform_settings', 0);
    }

    public function test_city_autocomplete_settings_validate_the_photon_url(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.location-autocomplete.update'), [
                'provider' => 'photon',
                'photon_url' => 'not-a-url',
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasErrors('photon_url');

        $this->assertDatabaseCount('platform_settings', 0);
    }
}
