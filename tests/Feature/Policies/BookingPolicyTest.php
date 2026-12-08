<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Space;
use App\Models\User;
use App\Policies\BookingPolicy;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 09:15'));
    $this->policy = new BookingPolicy;
    $this->member = User::factory()->create();
    $this->admin = User::factory()->admin()->create();
});

function memberBooking(User $owner, string $start, string $end, BookingStatus $status = BookingStatus::Confirmed): Booking
{
    return Booking::factory()->for($owner)->between(
        CarbonImmutable::parse($start),
        CarbonImmutable::parse($end),
    )->create(['status' => $status]);
}

it('applies the 2-hour cancellation cutoff to members', function (string $start, bool $allowed) {
    $booking = memberBooking($this->member, $start, '2026-12-07 13:00');

    expect($this->policy->cancel($this->member, $booking)->allowed())->toBe($allowed);
})->with([
    'starts in 2h01m' => ['2026-12-07 11:16', true],
    'starts in exactly 2h' => ['2026-12-07 11:15', false],
    'starts in 1h45m' => ['2026-12-07 11:00', false],
    'already in progress' => ['2026-12-07 09:00', false],
]);

it('lets admins cancel until the booking ends', function (string $start, string $end, bool $allowed) {
    $booking = memberBooking($this->member, $start, $end);

    expect($this->policy->cancel($this->admin, $booking)->allowed())->toBe($allowed);
})->with([
    'starts in 45 minutes' => ['2026-12-07 10:00', '2026-12-07 11:00', true],
    'in progress' => ['2026-12-07 09:00', '2026-12-07 10:00', true],
    'already ended' => ['2026-12-07 08:00', '2026-12-07 09:00', false],
]);

it('only cancels confirmed bookings', function (BookingStatus $status) {
    $booking = memberBooking($this->member, '2026-12-09 10:00', '2026-12-09 11:00', $status);

    expect($this->policy->cancel($this->member, $booking)->allowed())->toBeFalse()
        ->and($this->policy->cancel($this->admin, $booking)->allowed())->toBeFalse();
})->with([BookingStatus::Cancelled, BookingStatus::Completed]);

it("treats other members' bookings as not found", function () {
    $booking = memberBooking(User::factory()->create(), '2026-12-09 10:00', '2026-12-09 11:00');

    $view = $this->policy->view($this->member, $booking);
    $cancel = $this->policy->cancel($this->member, $booking);

    expect($view->allowed())->toBeFalse()
        ->and($view->status())->toBe(404)
        ->and($cancel->status())->toBe(404);
});

it('lets owners and admins view a booking', function () {
    $booking = memberBooking($this->member, '2026-12-09 10:00', '2026-12-09 11:00');

    expect($this->policy->view($this->member, $booking)->allowed())->toBeTrue()
        ->and($this->policy->view($this->admin, $booking)->allowed())->toBeTrue();
});

it('only allows booking active spaces', function () {
    expect($this->policy->create($this->member, Space::factory()->create())->allowed())->toBeTrue()
        ->and($this->policy->create($this->member, Space::factory()->inactive()->create())->allowed())->toBeFalse();
});
