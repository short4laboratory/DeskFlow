<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use Carbon\CarbonImmutable;

it('marks confirmed bookings that have ended as completed', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 12:00'));

    $ended = Booking::factory()->between(now()->subHours(3), now()->subHour())->create();
    $endsNow = Booking::factory()->between(now()->subHour(), now())->create();
    $inProgress = Booking::factory()->between(now()->subHour(), now()->addHour())->create();
    $cancelled = Booking::factory()->cancelled()->between(now()->subHours(3), now()->subHour())->create();

    $this->artisan('bookings:complete')
        ->expectsOutputToContain('Marked 2 finished booking(s) as completed.')
        ->assertSuccessful();

    expect($ended->fresh()->status)->toBe(BookingStatus::Completed)
        ->and($endsNow->fresh()->status)->toBe(BookingStatus::Completed)
        ->and($inProgress->fresh()->status)->toBe(BookingStatus::Confirmed)
        ->and($cancelled->fresh()->status)->toBe(BookingStatus::Cancelled);
});
