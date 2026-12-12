<?php

namespace Tests\Feature;

use App\Enums\VacancyStatus;
use App\Models\Company;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class EmployerVacancyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_employer_can_view_vacancies_index(): void
    {
        $employer = User::factory()->employer()->create(['name' => 'Northwind Housing']);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.index'))
            ->assertOk()
            ->assertSee('No vacancies yet')
            ->assertSee('Northwind Housing');
    }

    public function test_employer_can_view_vacancy_create_form(): void
    {
        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)
            ->get(route('employer.vacancies.create'))
            ->assertOk()
            ->assertSee('Post a vacancy')
            ->assertSee('Matching signals');
    }

    public function test_employer_can_view_vacancy_edit_form(): void
    {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create();
        $vacancy = Vacancy::factory()->for($company)->create(['title' => 'Editable campus role']);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.edit', $vacancy))
            ->assertOk()
            ->assertSee('Editable campus role')
            ->assertSee('Visibility');
    }

    public function test_employer_can_create_a_draft_vacancy(): void
    {
        $employer = User::factory()->employer()->create();

        $response = $this->actingAs($employer)
            ->post(route('employer.vacancies.store'), $this->vacancyPayload());

        $vacancy = Vacancy::query()->firstOrFail();

        $response->assertRedirect(route('employer.vacancies.edit', $vacancy));
        $response->assertSessionHas('status', 'Vacancy saved as a draft.');

        $this->assertSame(VacancyStatus::Draft, $vacancy->status);
        $this->assertSame(['Customer service', 'Communication'], $vacancy->required_skills);
        $this->assertDatabaseHas('vacancies', [
            'title' => 'Campus retail assistant',
            'status' => 'draft',
        ]);
    }

    public function test_duplicate_vacancy_titles_receive_unique_slugs(): void
    {
        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)
            ->post(route('employer.vacancies.store'), $this->vacancyPayload());

        $this->actingAs($employer)
            ->post(route('employer.vacancies.store'), $this->vacancyPayload());

        $slugs = Vacancy::query()->pluck('slug');

        $this->assertCount(2, $slugs);
        $this->assertNotSame($slugs[0], $slugs[1]);
    }

    public function test_vacancy_validation_rejects_an_invalid_salary_range(): void
    {
        $employer = User::factory()->employer()->create();

        $response = $this->actingAs($employer)
            ->from(route('employer.vacancies.create'))
            ->post(route('employer.vacancies.store'), $this->vacancyPayload([
                'salary_min' => 50000,
                'salary_max' => 40000,
            ]));

        $response->assertRedirect(route('employer.vacancies.create'));
        $response->assertSessionHasErrors('salary_max');
        $this->assertDatabaseCount('vacancies', 0);
    }

    public function test_employer_can_update_own_vacancy(): void
    {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create();
        $vacancy = Vacancy::factory()->for($company)->create(['title' => 'Old title']);

        $this->actingAs($employer)
            ->put(route('employer.vacancies.update', $vacancy), $this->vacancyPayload([
                'title' => 'New title',
                'required_skills' => 'Excel, Customer service, Excel',
            ]))
            ->assertRedirect();

        $vacancy->refresh();

        $this->assertSame('New title', $vacancy->title);
        $this->assertSame(['Excel', 'Customer service'], $vacancy->required_skills);
    }

    public function test_employer_cannot_update_another_employers_vacancy(): void
    {
        $employer = User::factory()->employer()->create();
        $vacancy = Vacancy::factory()->create(['title' => 'Protected title']);

        $this->actingAs($employer)
            ->put(route('employer.vacancies.update', $vacancy), $this->vacancyPayload([
                'title' => 'Hijacked title',
            ]))
            ->assertNotFound();

        $this->assertSame('Protected title', $vacancy->fresh()->title);
    }

    public function test_employer_can_publish_and_close_a_vacancy(): void
    {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create();
        $vacancy = Vacancy::factory()->for($company)->create();

        $this->actingAs($employer)
            ->patch(route('employer.vacancies.publish', $vacancy))
            ->assertRedirect();

        $vacancy->refresh();

        $this->assertSame(VacancyStatus::Published, $vacancy->status);
        $this->assertNotNull($vacancy->published_at);
        $this->assertNull($vacancy->closed_at);

        $this->actingAs($employer)
            ->patch(route('employer.vacancies.close', $vacancy))
            ->assertRedirect();

        $vacancy->refresh();

        $this->assertSame(VacancyStatus::Closed, $vacancy->status);
        $this->assertNotNull($vacancy->closed_at);
    }

    public function test_employer_can_delete_own_vacancy(): void
    {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create();
        $vacancy = Vacancy::factory()->for($company)->create();

        $this->actingAs($employer)
            ->delete(route('employer.vacancies.destroy', $vacancy))
            ->assertRedirect(route('employer.vacancies.index'));

        $this->assertModelMissing($vacancy);
    }

    public function test_employer_cannot_delete_another_employers_vacancy(): void
    {
        $employer = User::factory()->employer()->create();
        $vacancy = Vacancy::factory()->create();

        $this->actingAs($employer)
            ->delete(route('employer.vacancies.destroy', $vacancy))
            ->assertNotFound();

        $this->assertModelExists($vacancy);
    }

    public function test_student_cannot_access_employer_vacancy_management(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('employer.vacancies.index'))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function vacancyPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Campus retail assistant',
            'summary' => 'Help students find what they need in our campus store.',
            'description' => 'Serve customers, restock shelves, and keep the store welcoming.',
            'responsibilities' => 'Serve customers and support deliveries.',
            'requirements' => 'Friendly, reliable, and comfortable speaking English.',
            'benefits' => 'Flexible shifts and staff discount.',
            'application_url' => 'https://northwind.test/careers/campus-retail-assistant',
            'employment_type' => 'part_time',
            'workplace_type' => 'on_site',
            'city' => 'Manchester',
            'country' => 'United Kingdom',
            'salary_min' => 12,
            'salary_max' => 14,
            'salary_currency' => 'GBP',
            'salary_period' => 'hour',
            'hours_per_week' => 20,
            'start_date' => '2026-09-01',
            'application_deadline' => '2026-08-01',
            'positions_available' => 2,
            'required_skills' => 'Customer service, Communication, Customer service',
            'preferred_skills' => 'Spanish',
            'min_study_level' => 'bachelor',
            'experience_level' => 'entry',
        ], $overrides);
    }
}
