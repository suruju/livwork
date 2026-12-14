<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\JobMatch;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use App\Models\VacancyUnlock;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AdminCandidatePricingTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_admin_can_view_candidate_unlock_pricing(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Candidate unlock pricing')
            ->assertSee('Free candidate previews')
            ->assertSee('Free preview candidates')
            ->assertSee('Jobseeker appointment deposit')
            ->assertSee('29.00');
    }

    public function test_non_admin_cannot_view_or_update_candidate_unlock_pricing(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('admin.settings.edit'))
            ->assertForbidden();

        $this->actingAs($student)
            ->put(route('admin.settings.update'), [
                'price' => '50.00',
                'currency' => 'EUR',
            ])
            ->assertForbidden();

        $this->actingAs($student)
            ->put(route('admin.settings.free-preview.update'), [
                'free_preview_limit' => 5,
            ])
            ->assertForbidden();
    }

    public function test_admin_can_update_candidate_unlock_price_and_currency(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), [
                'price' => '45.50',
                'currency' => 'EUR',
            ])
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertDatabaseHas('platform_settings', [
            'name' => 'candidate_unlock.price_minor',
            'value' => '4550',
        ]);
        $this->assertDatabaseHas('platform_settings', [
            'name' => 'candidate_unlock.currency',
            'value' => 'EUR',
        ]);
    }

    public function test_configured_price_is_snapshotted_when_employer_unlocks_candidates(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'price' => '45.50',
                'currency' => 'EUR',
            ]);

        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create();
        $vacancy = Vacancy::factory()->for($company)->published()->create();

        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create();

        JobMatch::factory()
            ->for($vacancy)
            ->for($profile, 'studentProfile')
            ->create(['score' => 82]);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.unlock', $vacancy))
            ->assertRedirect(route('employer.vacancies.candidates.index', $vacancy));

        $unlock = VacancyUnlock::query()->firstOrFail();

        $this->assertSame(4550, $unlock->amount);
        $this->assertSame('EUR', $unlock->currency);
    }

    public function test_admin_can_update_the_free_preview_candidate_limit(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.free-preview.update'), [
                'free_preview_limit' => 3,
            ])
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertDatabaseHas('platform_settings', [
            'name' => 'candidate_unlock.free_preview_limit',
            'value' => '3',
        ]);
    }

    public function test_free_preview_limit_validation_rejects_out_of_range_values(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.free-preview.update'), [
                'free_preview_limit' => -1,
            ])
            ->assertSessionHasErrors('free_preview_limit');

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.free-preview.update'), [
                'free_preview_limit' => 51,
            ])
            ->assertSessionHasErrors('free_preview_limit');
    }

    public function test_admin_can_update_the_appointment_deposit_and_refundable_amount(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.appointment.update'), [
                'appointment_amount' => '120.50',
                'refundable_amount' => '80.00',
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status', 'Appointment deposit updated.');

        $this->assertDatabaseHas('platform_settings', [
            'name' => 'appointment.amount_minor',
            'value' => '12050',
        ]);
        $this->assertDatabaseHas('platform_settings', [
            'name' => 'appointment.refundable_minor',
            'value' => '8000',
        ]);
    }

    public function test_appointment_deposit_validation_rejects_refundable_above_amount(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.appointment.update'), [
                'appointment_amount' => '50.00',
                'refundable_amount' => '80.00',
            ])
            ->assertSessionHasErrors('refundable_amount');

        $this->assertDatabaseMissing('platform_settings', [
            'name' => 'appointment.amount_minor',
            'value' => '5000',
        ]);
    }

    public function test_admin_can_update_the_accommodation_reserve_deposit_and_refundable_amount(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Accommodation reserve deposit');

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.accommodation-reserve.update'), [
                'accommodation_amount' => '150.00',
                'accommodation_refundable_amount' => '100.00',
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status', 'Accommodation reserve deposit updated.');

        $this->assertDatabaseHas('platform_settings', [
            'name' => 'accommodation_reserve.amount_minor',
            'value' => '15000',
        ]);
        $this->assertDatabaseHas('platform_settings', [
            'name' => 'accommodation_reserve.refundable_minor',
            'value' => '10000',
        ]);
    }

    public function test_accommodation_reserve_validation_rejects_refundable_above_amount(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.accommodation-reserve.update'), [
                'accommodation_amount' => '50.00',
                'accommodation_refundable_amount' => '80.00',
            ])
            ->assertSessionHasErrors('accommodation_refundable_amount');

        $this->assertDatabaseMissing('platform_settings', [
            'name' => 'accommodation_reserve.amount_minor',
            'value' => '5000',
        ]);
    }

    public function test_admin_pricing_validation_rejects_invalid_values(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), [
                'price' => '0',
                'currency' => 'XYZ',
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasErrors(['price', 'currency']);

        $this->assertDatabaseCount('platform_settings', 0);
    }
}
