<?php

use App\Models\Amenity;
use App\Models\Booking;
use App\Models\Space;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 09:15'));
});

it('lists active spaces from smallest to largest', function () {
    Space::factory()->create(['name' => 'Large', 'capacity' => 12]);
    Space::factory()->create(['name' => 'Small', 'capacity' => 2]);
    Space::factory()->inactive()->create(['name' => 'Closed']);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('spaces/index')
            ->has('spaces', 2)
            ->where('spaces.0.name', 'Small')
            ->where('spaces.1.name', 'Large')
            ->where('spaces.0.open_slots', null)
            ->where('today', '2026-12-07'));
});

it('filters by minimum capacity', function () {
    Space::factory()->create(['capacity' => 2]);
    Space::factory()->create(['capacity' => 6]);
    Space::factory()->create(['capacity' => 12]);

    $this->get('/?capacity=6')
        ->assertInertia(fn (Assert $page) => $page
            ->has('spaces', 2)
            ->where('filters.capacity', 6));
});

it('only shows spaces that have every selected amenity', function () {
    $display = Amenity::factory()->create(['name' => '4K Display']);
    $whiteboard = Amenity::factory()->create(['name' => 'Whiteboard']);

    Space::factory()->hasAttached([$display, $whiteboard])->create(['name' => 'Both']);
    Space::factory()->hasAttached($display)->create(['name' => 'Display only']);
    Space::factory()->create(['name' => 'Neither']);

    $this->get("/?amenities[]={$display->id}&amenities[]={$whiteboard->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->has('spaces', 1)
            ->where('spaces.0.name', 'Both')
            ->where('filters.amenities', [$display->id, $whiteboard->id]));
});

it('hides spaces that are fully booked on the chosen date', function () {
    $full = Space::factory()->create(['name' => 'Full', 'opens_at' => '08:00:00', 'closes_at' => '10:00:00']);
    $open = Space::factory()->create(['name' => 'Open', 'opens_at' => '08:00:00', 'closes_at' => '10:00:00']);

    Booking::factory()->for($full)->between(
        CarbonImmutable::parse('2026-12-08 08:00'),
        CarbonImmutable::parse('2026-12-08 10:00'),
    )->create();
    Booking::factory()->for($open)->between(
        CarbonImmutable::parse('2026-12-08 08:00'),
        CarbonImmutable::parse('2026-12-08 09:00'),
    )->create();

    $this->get('/?date=2026-12-08')
        ->assertInertia(fn (Assert $page) => $page
            ->has('spaces', 1)
            ->where('spaces.0.name', 'Open')
            ->where('spaces.0.open_slots', 1)
            ->where('filters.date', '2026-12-08'));
});

it('ignores malformed filters instead of failing', function (string $query) {
    Space::factory()->count(2)->create();

    $this->get('/?'.$query)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('spaces', 2)
            ->where('filters', ['capacity' => null, 'amenities' => [], 'date' => null]));
})->with([
    'non-numeric capacity' => ['capacity=lots'],
    'zero capacity' => ['capacity=0'],
    'junk amenity ids' => ['amenities[]=abc&amenities[]=-3'],
    'impossible date' => ['date=2026-02-31'],
    'wrong date format' => ['date=08/12/2026'],
]);

it('moves a past date up to today', function () {
    Space::factory()->create();

    $this->get('/?date=2020-01-01')
        ->assertInertia(fn (Assert $page) => $page->where('filters.date', '2026-12-07'));
});

it('runs the same number of queries however many spaces there are', function () {
    $queriesFor = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/?date=2026-12-08')->assertOk();

        return count(DB::getQueryLog());
    };

    Space::factory()->count(2)->hasAmenities(2)->create();
    $few = $queriesFor();

    Space::factory()->count(8)->hasAmenities(2)->create();
    $many = $queriesFor();

    expect($many)->toBe($few);
});

it('shows a space with its hourly slots for the chosen date', function () {
    $space = Space::factory()->hasAmenities(2)->create(['opens_at' => '08:00:00', 'closes_at' => '12:00:00']);

    $this->get("/spaces/{$space->slug}?date=2026-12-08")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('spaces/show')
            ->where('space.slug', $space->slug)
            ->where('space.opens_at', '08:00')
            ->has('space.amenities', 2)
            ->where('date', '2026-12-08')
            ->has('slots', 4)
            ->where('slots.0.label', '08:00')
            ->where('slots.0.available', true));
});

it('defaults the space page to today', function () {
    $space = Space::factory()->create(['opens_at' => '08:00:00', 'closes_at' => '12:00:00']);

    $this->get("/spaces/{$space->slug}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('date', '2026-12-07')
            ->where('slots.0.reason', 'past')
            ->where('slots.2.available', true));
});

it('returns 404 for inactive or unknown spaces', function () {
    $inactive = Space::factory()->inactive()->create();

    $this->get("/spaces/{$inactive->slug}")->assertNotFound();
    $this->get('/spaces/does-not-exist')->assertNotFound();
});
