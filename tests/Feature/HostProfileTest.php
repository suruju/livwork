<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class HostProfileTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_verified_host_can_view_their_profile_form(): void
    {
        $host = User::factory()->student()->verifiedHost()->create(['name' => 'Amina Host']);
        $host->hostProfileOrCreate()->update([
            'phone' => '+44 7700 900000',
            'city' => 'Manchester',
            'country' => 'United Kingdom',
            'bio' => 'I host international students in a quiet shared house.',
            'languages' => ['English', 'French'],
        ]);

        $this->actingAs($host)
            ->get(route('host.profile.edit'))
            ->assertOk()
            ->assertSee('Your host profile')
            ->assertSee('Student preview')
            ->assertSee('Amina Host')
            ->assertSee('Manchester');
    }

    public function test_verified_host_can_update_their_profile(): void
    {
        $host = User::factory()->student()->verifiedHost()->create();

        $this->actingAs($host)
            ->put(route('host.profile.update'), [
                'phone' => '+44 7700 900111',
                'city' => 'Leeds',
                'country' => 'United Kingdom',
                'bio' => 'A welcoming room close to the bus route.',
                'languages' => 'English, Spanish, English',
            ])
            ->assertRedirect(route('host.profile.edit'))
            ->assertSessionHas('status', 'Host profile saved.');

        $profile = $host->hostProfile()->firstOrFail();

        $this->assertSame('+44 7700 900111', $profile->phone);
        $this->assertSame('Leeds', $profile->city);
        $this->assertSame(['English', 'Spanish'], $profile->languages);
    }

    public function test_unverified_host_cannot_update_a_host_profile(): void
    {
        $host = User::factory()->student()->unverifiedHost()->create();

        $this->actingAs($host)
            ->put(route('host.profile.update'), [
                'phone' => '+44 7700 900222',
                'city' => 'Bristol',
                'country' => 'United Kingdom',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('host_profiles', ['user_id' => $host->id]);
    }

    public function test_guest_is_redirected_from_the_host_profile(): void
    {
        $this->get(route('host.profile.edit'))->assertRedirect(route('login'));
    }
}
