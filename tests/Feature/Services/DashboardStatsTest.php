<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Space;
use App\Services\DashboardStats;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->stats = new DashboardStats;
    $this->space = Space::factory()->create(['hourly_rate_cents' => 1000, 'opens_at' => '08:00:00', 'closes_at' => '20:00:00']);
    $this->book = fn (string $start, string $end, BookingStatus $status = BookingStatus::Confirmed, ?Space $space = null) => Booking::factory()
        ->for($space ?? $this->space)
        ->between(CarbonImmutable::parse($start), CarbonImmutable::parse($end))
        ->create(['status' => $status]);
    $this->day = fn (string $day) => [CarbonImmutable::parse($day), CarbonImmutable::parse($day)->addDay()];
});

it('counts revenue from confirmed and completed bookings that start in the window', function () {
    ($this->book)('2026-12-07 10:00', '2026-12-07 12:00');                                // $20
    ($this->book)('2026-12-07 13:00', '2026-12-07 14:00', BookingStatus::Completed);     // $10
    ($this->book)('2026-12-07 15:00', '2026-12-07 16:00', BookingStatus::Cancelled);     // excluded
    ($this->book)('2026-12-08 10:00', '2026-12-08 11:00');                                // next day

    expect($this->stats->revenueCents(...($this->day)('2026-12-07')))->toBe(3000)
        ->and($this->stats->bookingCount(...($this->day)('2026-12-07')))->toBe(2);
});

it('breaks revenue down by day, including days without any', function () {
    ($this->book)('2026-12-08 10:00', '2026-12-08 11:00');

    expect($this->stats->dailyRevenueCents(CarbonImmutable::parse('2026-12-07'), CarbonImmutable::parse('2026-12-10')))
        ->toBe(['2026-12-07' => 0, '2026-12-08' => 1000, '2026-12-09' => 0]);
});

it('measures occupancy as booked hours over bookable hours of active spaces', function () {
    // One active space open 12 hours a day; an inactive one doesn't count.
    Space::factory()->inactive()->create();
    ($this->book)('2026-12-07 08:00', '2026-12-07 11:00');                             // 3 h
    ($this->book)('2026-12-07 12:00', '2026-12-07 13:00', BookingStatus::Cancelled);  // ignored

    expect($this->stats->occupancyRate(...($this->day)('2026-12-07')))->toBe(0.25);
});

it('counts bookings per day, separating cancellations', function () {
    ($this->book)('2026-12-07 10:00', '2026-12-07 11:00');
    ($this->book)('2026-12-07 11:00', '2026-12-07 12:00', BookingStatus::Cancelled);
    ($this->book)('2026-12-09 10:00', '2026-12-09 11:00', BookingStatus::Completed);

    $week = $this->stats->bookingsPerDay(CarbonImmutable::parse('2026-12-07'), CarbonImmutable::parse('2026-12-14'));

    expect($week)->toHaveCount(7)
        ->and($week['2026-12-07'])->toBe(['booked' => 1, 'cancelled' => 1])
        ->and($week['2026-12-08'])->toBe(['booked' => 0, 'cancelled' => 0])
        ->and($week['2026-12-09'])->toBe(['booked' => 1, 'cancelled' => 0]);
});
