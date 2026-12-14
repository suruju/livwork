<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\PropertySubmissionHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertySubmissionHistory>
 */
class PropertySubmissionHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'actor_id' => null,
            'action' => 'submitted',
            'from_status' => 'draft',
            'to_status' => 'pending_review',
            'reason' => null,
        ];
    }
}
