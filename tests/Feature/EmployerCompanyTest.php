<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class EmployerCompanyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_employer_can_view_company_profile(): void
    {
        $employer = User::factory()->employer()->create(['name' => 'Northwind Housing']);

        $this->actingAs($employer)
            ->get(route('employer.company.edit'))
            ->assertOk()
            ->assertSee('Tell students about your company')
            ->assertSee('Northwind Housing');

        $this->assertDatabaseHas('companies', [
            'user_id' => $employer->id,
            'name' => 'Northwind Housing',
        ]);
    }

    public function test_employer_can_update_company_profile(): void
    {
        $employer = User::factory()->employer()->create();

        $response = $this->actingAs($employer)
            ->put(route('employer.company.update'), [
                'name' => 'Bright Futures Ltd',
                'website' => 'https://bright-futures.test',
                'industry' => 'Hospitality',
                'company_size' => '11-50',
                'description' => 'We run student-friendly hotels and cafes.',
                'city' => 'Manchester',
                'country' => 'United Kingdom',
            ]);

        $response->assertRedirect(route('employer.company.edit'));
        $response->assertSessionHas('status', 'Company profile saved.');

        $this->assertDatabaseHas('companies', [
            'user_id' => $employer->id,
            'name' => 'Bright Futures Ltd',
            'industry' => 'Hospitality',
            'company_size' => '11-50',
        ]);
    }

    public function test_company_profile_rejects_an_invalid_website(): void
    {
        $employer = User::factory()->employer()->create();

        $response = $this->actingAs($employer)
            ->from(route('employer.company.edit'))
            ->put(route('employer.company.update'), [
                'name' => 'Bright Futures Ltd',
                'website' => 'not-a-url',
            ]);

        $response->assertRedirect(route('employer.company.edit'));
        $response->assertSessionHasErrors('website');
    }

    public function test_student_cannot_access_company_profile(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('employer.company.edit'))
            ->assertForbidden();
    }
}
