<?php

use App\Data\TimeSlot;
use Carbon\CarbonImmutable;

function slot(bool $booked, bool $past): TimeSlot
{
    $start = CarbonImmutable::parse('2026-12-08 10:00', 'UTC');

    return new TimeSlot($start, $start->addHour(), $booked, $past);
}

it('is only available when it is neither booked nor in the past', function (bool $booked, bool $past, bool $available) {
    expect(slot($booked, $past)->isAvailable())->toBe($available);
})->with([
    'free' => [false, false, true],
    'booked' => [true, false, false],
    'past' => [false, true, false],
    'booked and past' => [true, true, false],
]);

it('tells the frontend why a slot is unavailable, preferring "booked" over "past"', function (bool $booked, bool $past, ?string $reason) {
    expect(slot($booked, $past)->jsonSerialize()['reason'])->toBe($reason);
})->with([
    'free' => [false, false, null],
    'booked' => [true, false, 'booked'],
    'past' => [false, true, 'past'],
    'booked and past' => [true, true, 'booked'],
]);

it('serializes start and end with labels', function () {
    expect(slot(false, false)->jsonSerialize())->toMatchArray([
        'starts_at' => '2026-12-08T10:00:00+00:00',
        'ends_at' => '2026-12-08T11:00:00+00:00',
        'label' => '10:00',
        'end_label' => '11:00',
        'available' => true,
    ]);
});
