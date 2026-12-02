<?php

namespace Database\Factories;

use App\Models\Space;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Space>
 */
class SpaceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->word().' '.fake()->word()).' '.fake()->randomElement(['Room', 'Studio', 'Suite', 'Pod', 'Boardroom']);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->paragraph(),
            'capacity' => fake()->numberBetween(2, 20),
            'hourly_rate_cents' => fake()->randomElement([1500, 2500, 3500, 4500, 6000, 8500]),
            'opens_at' => '08:00:00',
            'closes_at' => '20:00:00',
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
