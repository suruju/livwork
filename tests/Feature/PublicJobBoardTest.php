<?php

namespace Tests\Feature;

use App\Models\Vacancy;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PublicJobBoardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_can_view_published_vacancies(): void
    {
        $published = Vacancy::factory()->published()->create(['title' => 'Visible campus role']);
        Vacancy::factory()->create(['title' => 'Hidden draft role']);
        Vacancy::factory()->closed()->create(['title' => 'Hidden closed role']);
        Vacancy::factory()->expired()->create(['title' => 'Hidden expired role']);

        $this->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('Find work that fits your landing')
            ->assertSee($published->title)
            ->assertSee($published->company->name)
            ->assertDontSee('Hidden draft role')
            ->assertDontSee('Hidden closed role')
            ->assertDontSee('Hidden expired role');
    }

    public function test_guest_can_view_a_published_vacancy(): void
    {
        $vacancy = Vacancy::factory()->published()->create([
            'title' => 'Barista team member',
            'summary' => 'Join a friendly campus coffee team.',
        ]);

        $this->get(route('jobs.show', $vacancy))
            ->assertOk()
            ->assertSee('Barista team member')
            ->assertSee('Join a friendly campus coffee team.')
            ->assertSee($vacancy->company->name);
    }

    public function test_draft_vacancy_is_not_publicly_visible(): void
    {
        $vacancy = Vacancy::factory()->create();

        $this->get(route('jobs.show', $vacancy))->assertNotFound();
    }

    public function test_closed_vacancy_is_not_publicly_visible(): void
    {
        $vacancy = Vacancy::factory()->closed()->create();

        $this->get(route('jobs.show', $vacancy))->assertNotFound();
    }

    public function test_expired_vacancy_is_not_publicly_visible(): void
    {
        $vacancy = Vacancy::factory()->expired()->create();

        $this->get(route('jobs.show', $vacancy))->assertNotFound();
    }

    public function test_job_board_can_filter_by_search_and_employment_type(): void
    {
        Vacancy::factory()->published()->create([
            'title' => 'Campus barista',
            'city' => 'Manchester',
            'employment_type' => 'part_time',
        ]);

        Vacancy::factory()->published()->create([
            'title' => 'Software engineering internship',
            'city' => 'London',
            'employment_type' => 'internship',
        ]);

        $this->get(route('jobs.index', [
            'q' => 'barista',
            'employment_type' => 'part_time',
        ]))
            ->assertOk()
            ->assertSee('Campus barista')
            ->assertDontSee('Software engineering internship');
    }

    public function test_job_board_can_filter_by_city(): void
    {
        Vacancy::factory()->published()->create([
            'title' => 'Manchester store assistant',
            'city' => 'Manchester',
        ]);

        Vacancy::factory()->published()->create([
            'title' => 'London store assistant',
            'city' => 'London',
        ]);

        $this->get(route('jobs.index', ['city' => 'Manchester']))
            ->assertOk()
            ->assertSee('Manchester store assistant')
            ->assertDontSee('London store assistant');
    }

    public function test_vacancy_page_escapes_user_supplied_content(): void
    {
        $vacancy = Vacancy::factory()->published()->create([
            'summary' => '<script>alert(1)</script>',
            'description' => '<script>alert(2)</script>',
        ]);

        $this->get(route('jobs.show', $vacancy))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(2)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<script>alert(2)</script>', false);
    }
}
