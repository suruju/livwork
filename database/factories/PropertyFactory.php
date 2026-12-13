<?php

namespace Database\Factories;

use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\RoomType;
use App\Models\HostProfile;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->randomElement(['Sunny room near campus', 'Modern city studio', 'Friendly shared house', 'Quiet apartment']);

        return [
            'host_profile_id' => HostProfile::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1000, 999999),
            'summary' => fake()->sentence(16),
            'description' => fake()->paragraphs(3, true),
            'property_type' => fake()->randomElement(PropertyType::cases()),
            'room_type' => fake()->randomElement(RoomType::cases()),
            'city' => fake()->city(),
            'country' => fake()->country(),
            'address_area' => fake()->streetName(),
            'google_maps_url' => null,
            'monthly_rent' => fake()->numberBetween(350, 1400),
            'currency' => fake()->randomElement(['GBP', 'EUR', 'USD']),
            'bills_included' => fake()->boolean(45),
            'deposit' => fake()->numberBetween(0, 1200),
            'available_from' => fake()->dateTimeBetween('now', '+4 months')->format('Y-m-d'),
            'minimum_stay_months' => fake()->numberBetween(1, 12),
            'bedrooms' => fake()->numberBetween(1, 5),
            'bathrooms' => fake()->numberBetween(1, 3),
            'area_dimension' => fake()->numberBetween(140, 900).' '.fake()->randomElement(['sq ft', 'sq m']),
            'max_guests' => fake()->numberBetween(1, 4),
            'amenities' => fake()->randomElements(['wifi', 'furnished', 'kitchen', 'laundry', 'heating'], 3),
            'house_rules' => fake()->paragraph(),
            'status' => PropertyStatus::Draft,
            'published_at' => null,
            'closed_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PropertyStatus::Published,
            'published_at' => now(),
            'closed_at' => null,
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PropertyStatus::Closed,
            'published_at' => now()->subMonth(),
            'closed_at' => now(),
        ]);
    }
}
