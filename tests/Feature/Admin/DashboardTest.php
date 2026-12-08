<?php

use App\Filament\Widgets\BookingStatsOverview;
use App\Filament\Widgets\WeeklyBookingsChart;
use App\Models\Booking;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 09:15'));
    $this->actingAs(User::factory()->admin()->create());
});

it('shows 30-day revenue, occupancy and the coming week', function () {
    $space = Space::factory()->create(['hourly_rate_cents' => 4500, 'opens_at' => '08:00:00', 'closes_at' => '20:00:00']);
    Booking::factory()->for($space)->past()->between(CarbonImmutable::parse('2026-12-01 10:00'), CarbonImmutable::parse('2026-12-01 12:00'))->create();
    Booking::factory()->for($space)->between(CarbonImmutable::parse('2026-12-09 10:00'), CarbonImmutable::parse('2026-12-09 11:00'))->create();

    Livewire::test(BookingStatsOverview::class)
        ->assertSee('Revenue (last 30 days)')
        ->assertSee('$90.00')
        ->assertSee('Occupancy (last 30 days)')
        ->assertSee('Bookings (next 7 days)')
        ->assertSee('$45.00 booked');
});

it('renders the bookings chart for each week filter', function (string $filter) {
    Livewire::test(WeeklyBookingsChart::class)
        ->set('filter', $filter)
        ->assertOk();
})->with(['last', 'this', 'next']);
