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
     * Amenity names and their icons (lucide icon names, rendered by the frontend).
     * The AmenitySeeder seeds exactly this list.
     *
     * @var array<string, string>
     */
    public const CATALOG = [
        '4K Display' => 'monitor',
        'Whiteboard' => 'pen-line',
        'Fiber Wi-Fi' => 'wifi',
        'Video Conferencing' => 'video',
        'Standing Desks' => 'armchair',
        'Coffee Machine' => 'coffee',
        'Natural Light' => 'sun',
        'Soundproofing' => 'volume-x',
    ];

    /**
     * Define the model's default state.
     *
     * Names get a numeric suffix so tests can create more amenities than the catalog holds
     * without hitting the unique name constraint.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->randomElement(array_keys(self::CATALOG));

        return [
            'name' => $name.' '.fake()->unique()->numberBetween(1, 999_999),
            'icon' => self::CATALOG[$name],
        ];
    }
}
