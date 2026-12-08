<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the demo: 8 amenities, 6 spaces, 15 users (incl. the two demo accounts) and 40 bookings.
     */
    public function run(): void
    {
        $this->call([
            AmenitySeeder::class,
            SpaceSeeder::class,
            UserSeeder::class,
            BookingSeeder::class,
        ]);
    }
}
