<?php

namespace Tests\Feature;

use App\Actions\Student\CalculateProfileCompleteness;
use App\Models\StudentEducation;
use App\Models\StudentExperience;
use App\Models\StudentProfile;
use App\Models\StudentSkill;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class StudentProfileCompletenessTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_missing_profile_has_no_completeness(): void
    {
        $completeness = app(CalculateProfileCompleteness::class)->handle(null);

        $this->assertSame(0, $completeness['score']);
        $this->assertFalse($completeness['completed']);
        $this->assertContains('Add a professional headline', $completeness['missing']);
        $this->assertContains('Add at least three skills', $completeness['missing']);
    }

    public function test_complete_profile_scores_one_hundred(): void
    {
        $profile = StudentProfile::factory()
            ->complete()
            ->has(StudentExperience::factory(), 'experiences')
            ->has(StudentEducation::factory(), 'educations')
            ->has(StudentSkill::factory()->count(3), 'skills')
            ->create();

        $completeness = app(CalculateProfileCompleteness::class)->handle(
            $profile->load(['experiences', 'educations', 'skills']),
        );

        $this->assertSame(100, $completeness['score']);
        $this->assertTrue($completeness['completed']);
        $this->assertSame([], $completeness['missing']);
    }

    public function test_profile_without_sections_reports_missing_child_entries(): void
    {
        $profile = StudentProfile::factory()->create();

        $completeness = app(CalculateProfileCompleteness::class)->handle(
            $profile->load(['experiences', 'educations', 'skills']),
        );

        $this->assertSame(55, $completeness['score']);
        $this->assertFalse($completeness['completed']);
        $this->assertContains('Add at least one education entry', $completeness['missing']);
        $this->assertContains('Add at least one work experience', $completeness['missing']);
        $this->assertContains('Add at least three skills', $completeness['missing']);
    }
}
