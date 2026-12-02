<?php

namespace Database\Factories;

use App\Models\Amenity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Amenity>
 */
class AmenityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement([
                '4K Display', 'Whiteboard', 'Fiber Wi-Fi', 'Video Conferencing',
                'Standing Desks', 'Coffee Machine', 'Natural Light', 'Soundproofing',
            ]),
            'icon' => fake()->randomElement(['monitor', 'pen-line', 'wifi', 'video', 'armchair', 'coffee', 'sun', 'volume-x']),
        ];
    }
}
