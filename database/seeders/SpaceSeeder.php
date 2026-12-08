<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\Space;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SpaceSeeder extends Seeder
{
    /**
     * @var list<array{name: string, description: string, capacity: int, hourly_rate_cents: int, opens_at: string, closes_at: string, amenities: list<string>}>
     */
    private const SPACES = [
        [
            'name' => 'Boardroom Alpha',
            'description' => 'Our flagship boardroom with a 12-seat walnut table, a wall-mounted 4K display and ceiling microphones. Built for client pitches and leadership offsites.',
            'capacity' => 12,
            'hourly_rate_cents' => 8500,
            'opens_at' => '08:00:00',
            'closes_at' => '20:00:00',
            'amenities' => ['4K Display', 'Video Conferencing', 'Whiteboard', 'Fiber Wi-Fi', 'Coffee Machine', 'Soundproofing'],
        ],
        [
            'name' => 'Focus Pod 1',
            'description' => 'A sound-dampened single-person pod for deep work and confidential calls. Adjustable desk, task lighting and a direct fiber line.',
            'capacity' => 1,
            'hourly_rate_cents' => 1500,
            'opens_at' => '07:00:00',
            'closes_at' => '22:00:00',
            'amenities' => ['Soundproofing', 'Fiber Wi-Fi', 'Standing Desks'],
        ],
        [
            'name' => 'Huddle Room',
            'description' => 'A bright corner room for quick stand-ups and pair programming. Floor-to-ceiling windows and a full-wall whiteboard.',
            'capacity' => 4,
            'hourly_rate_cents' => 2500,
            'opens_at' => '08:00:00',
            'closes_at' => '20:00:00',
            'amenities' => ['Whiteboard', 'Natural Light', 'Fiber Wi-Fi'],
        ],
        [
            'name' => 'Studio North',
            'description' => 'A flexible workshop space with movable tables, two 4K screens and plenty of daylight. Great for design sprints and team planning days.',
            'capacity' => 16,
            'hourly_rate_cents' => 6000,
            'opens_at' => '09:00:00',
            'closes_at' => '18:00:00',
            'amenities' => ['4K Display', 'Whiteboard', 'Natural Light', 'Standing Desks', 'Coffee Machine', 'Fiber Wi-Fi'],
        ],
        [
            'name' => 'Podcast Booth',
            'description' => 'An acoustically treated booth with two broadcast microphones, a mixer and a camera rig for video podcasts.',
            'capacity' => 2,
            'hourly_rate_cents' => 3500,
            'opens_at' => '10:00:00',
            'closes_at' => '20:00:00',
            'amenities' => ['Soundproofing', 'Video Conferencing'],
        ],
        [
            'name' => 'Meeting Room Beta',
            'description' => 'A comfortable mid-size meeting room with a conference camera and a 4K display. The default choice for client calls and interviews.',
            'capacity' => 6,
            'hourly_rate_cents' => 4500,
            'opens_at' => '08:00:00',
            'closes_at' => '20:00:00',
            'amenities' => ['4K Display', 'Video Conferencing', 'Fiber Wi-Fi', 'Coffee Machine'],
        ],
    ];

    public function run(): void
    {
        $amenities = Amenity::pluck('id', 'name');

        foreach (self::SPACES as $data) {
            $space = Space::updateOrCreate(
                ['slug' => Str::slug($data['name'])],
                collect($data)->except('amenities')->all(),
            );

            $space->amenities()->sync($amenities->only($data['amenities'])->values());
        }
    }
}
