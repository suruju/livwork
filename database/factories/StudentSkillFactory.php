<?php

namespace Database\Factories;

use App\Models\StudentProfile;
use App\Models\StudentSkill;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentSkill>
 */
class StudentSkillFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_profile_id' => StudentProfile::factory(),
            'name' => fake()->unique()->randomElement([
                'Communication',
                'Customer service',
                'Data analysis',
                'Figma',
                'JavaScript',
                'Leadership',
                'Microsoft Excel',
                'Project management',
                'Python',
                'Sales',
            ]),
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }
}
