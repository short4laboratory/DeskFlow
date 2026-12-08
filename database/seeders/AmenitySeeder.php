<?php

namespace Database\Seeders;

use App\Models\Amenity;
use Database\Factories\AmenityFactory;
use Illuminate\Database\Seeder;

class AmenitySeeder extends Seeder
{
    public function run(): void
    {
        foreach (AmenityFactory::CATALOG as $name => $icon) {
            Amenity::updateOrCreate(['name' => $name], ['icon' => $icon]);
        }
    }
}
