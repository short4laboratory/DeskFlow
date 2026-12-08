<?php

use App\Data\TimeSlot;
use App\Models\Booking;
use App\Models\Space;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 09:15'));
    $this->service = new AvailabilityService;
    $this->space = Space::factory()->create(['opens_at' => '08:00:00', 'closes_at' => '20:00:00']);
    $this->tomorrow = CarbonImmutable::parse('2026-12-08');
});

/**
 * @param  list<TimeSlot>  $slots
 * @return array<string, bool>
 */
function availabilityByLabel(array $slots): array
{
    return collect($slots)->mapWithKeys(fn (TimeSlot $slot) => [$slot->startsAt->format('H:i') => $slot->isAvailable()])->all();
}

it('offers one slot per hour within operating hours', function () {
    $slots = $this->service->slotsFor($this->space, $this->tomorrow);

    expect($slots)->toHaveCount(12)
        ->and($slots[0]->startsAt->toDateTimeString())->toBe('2026-12-08 08:00:00')
        ->and(end($slots)->endsAt->toDateTimeString())->toBe('2026-12-08 20:00:00')
        ->and(collect($slots)->every(fn (TimeSlot $slot) => $slot->isAvailable()))->toBeTrue();
});

it('marks every hour a confirmed booking covers as booked', function () {
    Booking::factory()->for($this->space)->between(
        $this->tomorrow->setTime(10, 0),
        $this->tomorrow->setTime(13, 0),
    )->create();

    $availability = availabilityByLabel($this->service->slotsFor($this->space, $this->tomorrow));

    expect($availability['09:00'])->toBeTrue()
        ->and($availability['10:00'])->toBeFalse()
        ->and($availability['11:00'])->toBeFalse()
        ->and($availability['12:00'])->toBeFalse()
        ->and($availability['13:00'])->toBeTrue();
});

it('ignores cancelled bookings and other spaces', function () {
    Booking::factory()->for($this->space)->cancelled()->between(
        $this->tomorrow->setTime(10, 0),
        $this->tomorrow->setTime(11, 0),
    )->create();
    Booking::factory()->between(
        $this->tomorrow->setTime(11, 0),
        $this->tomorrow->setTime(12, 0),
    )->create();

    $availability = availabilityByLabel($this->service->slotsFor($this->space, $this->tomorrow));

    expect($availability['10:00'])->toBeTrue()
        ->and($availability['11:00'])->toBeTrue();
});

it('marks slots that have already started as past', function () {
    $slots = collect($this->service->slotsFor($this->space, CarbonImmutable::parse('2026-12-07')))
        ->keyBy(fn (TimeSlot $slot) => $slot->startsAt->format('H:i'));

    expect($slots['08:00']->isPast)->toBeTrue()
        ->and($slots['09:00']->isPast)->toBeTrue() // in progress at 09:15
        ->and($slots['10:00']->isPast)->toBeFalse()
        ->and($slots['09:00']->jsonSerialize()['reason'])->toBe('past');
});

it('only offers whole hours that fit inside opening hours', function () {
    $space = Space::factory()->create(['opens_at' => '08:30:00', 'closes_at' => '12:30:00']);

    $labels = array_keys(availabilityByLabel($this->service->slotsFor($space, $this->tomorrow)));

    expect($labels)->toBe(['09:00', '10:00', '11:00']);
});

it('offers nothing for an inactive space', function () {
    $space = Space::factory()->inactive()->create();

    expect($this->service->slotsFor($space, $this->tomorrow))->toBe([]);
});

it('serializes slots for the frontend', function () {
    Booking::factory()->for($this->space)->between(
        $this->tomorrow->setTime(8, 0),
        $this->tomorrow->setTime(9, 0),
    )->create();

    $first = $this->service->slotsFor($this->space, $this->tomorrow)[0];

    expect(json_decode(json_encode($first), true))->toBe([
        'starts_at' => '2026-12-08T08:00:00+00:00',
        'ends_at' => '2026-12-08T09:00:00+00:00',
        'label' => '08:00',
        'end_label' => '09:00',
        'available' => false,
        'reason' => 'booked',
    ]);
});
