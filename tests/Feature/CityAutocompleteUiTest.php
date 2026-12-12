<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CityAutocompleteUiTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_public_job_and_housing_filters_use_city_autocomplete(): void
    {
        $this->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('data-city-autocomplete', false)
            ->assertSee('name="city"', false)
            ->assertDontSee('data-country-input', false);

        $this->get(route('housing.index'))
            ->assertOk()
            ->assertSee('data-city-autocomplete', false)
            ->assertSee('name="city"', false)
            ->assertDontSee('data-country-input', false);
    }

    public function test_student_profile_city_fields_use_city_autocomplete(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->assertSee('data-city-autocomplete', false)
            ->assertSee('data-country-input="country"', false)
            ->assertSee('name="city"', false)
            ->assertSee('name="preferred_city"', false);
    }

    public function test_employer_company_and_vacancy_city_fields_use_city_autocomplete(): void
    {
        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)
            ->get(route('employer.company.edit'))
            ->assertOk()
            ->assertSee('data-city-autocomplete', false)
            ->assertSee('data-country-input="country"', false)
            ->assertSee('name="city"', false);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.create'))
            ->assertOk()
            ->assertSee('data-city-autocomplete', false)
            ->assertSee('data-country-input="country"', false)
            ->assertSee('name="city"', false);
    }

    public function test_host_profile_and_property_city_fields_use_city_autocomplete(): void
    {
        $host = User::factory()->student()->verifiedHost()->create();

        $this->actingAs($host)
            ->get(route('host.profile.edit'))
            ->assertOk()
            ->assertSee('data-city-autocomplete', false)
            ->assertSee('data-country-input="country"', false)
            ->assertSee('name="city"', false);

        $this->actingAs($host)
            ->get(route('host.properties.create'))
            ->assertOk()
            ->assertSee('data-city-autocomplete', false)
            ->assertSee('data-country-input="country"', false)
            ->assertSee('name="city"', false);
    }
}
