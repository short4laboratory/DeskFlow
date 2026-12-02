<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Space;

beforeEach(function () {
    $this->space = Space::factory()->create(['hourly_rate_cents' => 4500]);
    $this->day = now()->addDay()->startOfDay();

    // Existing booking: 10:00–12:00
    Booking::factory()->for($this->space)->between(
        $this->day->copy()->setTime(10, 0),
        $this->day->copy()->setTime(12, 0),
    )->create();
});

function overlapCount(Space $space, string $start, string $end, $day): int
{
    [$sh, $sm] = explode(':', $start);
    [$eh, $em] = explode(':', $end);

    return Booking::whereBelongsTo($space)->blocking()->overlapping(
        $day->copy()->setTime((int) $sh, (int) $sm),
        $day->copy()->setTime((int) $eh, (int) $em),
    )->count();
}

it('treats back-to-back bookings as non-overlapping', function (string $start, string $end) {
    expect(overlapCount($this->space, $start, $end, $this->day))->toBe(0);
})->with([
    'ends exactly at existing start' => ['09:00', '10:00'],
    'starts exactly at existing end' => ['12:00', '13:00'],
]);

it('detects partial, contained and enclosing overlaps', function (string $start, string $end) {
    expect(overlapCount($this->space, $start, $end, $this->day))->toBe(1);
})->with([
    'overlaps the start' => ['09:00', '11:00'],
    'overlaps the end' => ['11:00', '13:00'],
    'inside existing' => ['10:30', '11:30'],
    'encloses existing' => ['09:00', '13:00'],
    'identical interval' => ['10:00', '12:00'],
]);

it('ignores cancelled bookings when checking overlap', function () {
    Booking::query()->update(['status' => BookingStatus::Cancelled]);

    expect(overlapCount($this->space, '10:00', '12:00', $this->day))->toBe(0);
});

it('generates a DF- reference code and computes the price', function () {
    $booking = Booking::firstOrFail();

    expect($booking->reference_code)->toMatch('/^DF-[A-Z0-9]{6}$/')
        ->and($booking->total_amount_cents)->toBe(9000)
        ->and($booking->status)->toBe(BookingStatus::Confirmed);
});
