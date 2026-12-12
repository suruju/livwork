<?php

namespace Database\Factories;

use App\Models\JobMatch;
use App\Models\StudentProfile;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobMatch>
 */
class JobMatchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $score = fake()->numberBetween(40, 96);

        return [
            'student_profile_id' => StudentProfile::factory(),
            'vacancy_id' => Vacancy::factory(),
            'score' => $score,
            'breakdown' => [
                'components' => [
                    [
                        'key' => 'required_skills',
                        'label' => __('Required skills'),
                        'score' => (int) round(40 * $score / 100),
                        'max' => 40,
                        'detail' => __('Required skills are compared with your profile.'),
                    ],
                    [
                        'key' => 'preferred_skills',
                        'label' => __('Preferred skills'),
                        'score' => (int) round(10 * $score / 100),
                        'max' => 10,
                        'detail' => __('Preferred skills add extra weight.'),
                    ],
                    [
                        'key' => 'study_level',
                        'label' => __('Study level'),
                        'score' => (int) round(20 * $score / 100),
                        'max' => 20,
                        'detail' => __('Your study level is compared with the role.'),
                    ],
                    [
                        'key' => 'experience',
                        'label' => __('Experience'),
                        'score' => (int) round(15 * $score / 100),
                        'max' => 15,
                        'detail' => __('Your experience is compared with the role.'),
                    ],
                    [
                        'key' => 'location',
                        'label' => __('Location'),
                        'score' => (int) round(10 * $score / 100),
                        'max' => 10,
                        'detail' => __('Your preferred location is compared with the role.'),
                    ],
                    [
                        'key' => 'availability',
                        'label' => __('Availability'),
                        'score' => (int) round(5 * $score / 100),
                        'max' => 5,
                        'detail' => __('Your arrival date is compared with the start date.'),
                    ],
                ],
                'matched_skills' => [],
                'missing_skills' => [],
            ],
            'calculated_at' => now(),
        ];
    }
}
