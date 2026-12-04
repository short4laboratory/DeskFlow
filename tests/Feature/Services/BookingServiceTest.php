<?php

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingException;
use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\Space;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 09:15'));
    $this->service = new BookingService;
    $this->user = User::factory()->create();
    $this->space = Space::factory()->create([
        'hourly_rate_cents' => 4500,
        'opens_at' => '08:00:00',
        'closes_at' => '20:00:00',
    ]);
    $this->at = fn (int $hour) => CarbonImmutable::parse('2026-12-08')->setTime($hour, 0);
});

it('creates a confirmed booking priced by the hour', function () {
    $booking = $this->service->book($this->user, $this->space, ($this->at)(10), ($this->at)(12));

    expect($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->total_amount_cents)->toBe(9000)
        ->and($booking->user->is($this->user))->toBeTrue()
        ->and($booking->reference_code)->toMatch('/^DF-[A-Z0-9]{6}$/');
});

it('rejects a booking that overlaps a confirmed one', function (int $start, int $end) {
    $this->service->book($this->user, $this->space, ($this->at)(10), ($this->at)(12));

    expect(fn () => $this->service->book(User::factory()->create(), $this->space, ($this->at)($start), ($this->at)($end)))
        ->toThrow(SlotUnavailableException::class);

    expect(Booking::count())->toBe(1);
})->with([
    'same slot' => [10, 12],
    'overlaps start' => [9, 11],
    'overlaps end' => [11, 13],
    'encloses' => [9, 13],
]);

it('allows back-to-back bookings', function () {
    $this->service->book($this->user, $this->space, ($this->at)(10), ($this->at)(11));
    $this->service->book($this->user, $this->space, ($this->at)(11), ($this->at)(12));
    $this->service->book($this->user, $this->space, ($this->at)(9), ($this->at)(10));

    expect(Booking::count())->toBe(3);
});

it('allows the same time in a different space', function () {
    $this->service->book($this->user, $this->space, ($this->at)(10), ($this->at)(11));
    $this->service->book($this->user, Space::factory()->create(), ($this->at)(10), ($this->at)(11));

    expect(Booking::count())->toBe(2);
});

it('frees the slot once a booking is cancelled', function () {
    $booking = $this->service->book($this->user, $this->space, ($this->at)(10), ($this->at)(11));
    $this->service->cancel($booking);

    $rebooked = $this->service->book(User::factory()->create(), $this->space, ($this->at)(10), ($this->at)(11));

    expect($rebooked->exists)->toBeTrue();
});

it('rejects bookings that break the booking rules', function (Closure $makeWindow, string $message) {
    [$start, $end] = $makeWindow();

    expect(fn () => $this->service->book($this->user, $this->space, $start, $end))
        ->toThrow(InvalidBookingException::class, $message);

    expect(Booking::count())->toBe(0);
})->with([
    'ends before it starts' => [fn () => [CarbonImmutable::parse('2026-12-08 11:00'), CarbonImmutable::parse('2026-12-08 10:00')], 'end after it starts'],
    'zero length' => [fn () => [CarbonImmutable::parse('2026-12-08 10:00'), CarbonImmutable::parse('2026-12-08 10:00')], 'end after it starts'],
    'not on the hour' => [fn () => [CarbonImmutable::parse('2026-12-08 10:30'), CarbonImmutable::parse('2026-12-08 11:30')], 'on the hour'],
    'already started' => [fn () => [CarbonImmutable::parse('2026-12-07 09:00'), CarbonImmutable::parse('2026-12-07 10:00')], 'already started'],
    'in the past' => [fn () => [CarbonImmutable::parse('2026-12-01 10:00'), CarbonImmutable::parse('2026-12-01 11:00')], 'already started'],
    'before opening' => [fn () => [CarbonImmutable::parse('2026-12-08 07:00'), CarbonImmutable::parse('2026-12-08 09:00')], 'open from 08:00 to 20:00'],
    'after closing' => [fn () => [CarbonImmutable::parse('2026-12-08 19:00'), CarbonImmutable::parse('2026-12-08 21:00')], 'open from 08:00 to 20:00'],
    'runs overnight' => [fn () => [CarbonImmutable::parse('2026-12-08 19:00'), CarbonImmutable::parse('2026-12-09 09:00')], 'open from 08:00 to 20:00'],
]);

it('rejects bookings for an inactive space', function () {
    $space = Space::factory()->inactive()->create();

    expect(fn () => $this->service->book($this->user, $space, ($this->at)(10), ($this->at)(11)))
        ->toThrow(InvalidBookingException::class, 'not currently accepting bookings');
});

it('re-checks the space inside the transaction', function () {
    // The caller holds a stale model that still looks active.
    $stale = Space::findOrFail($this->space->id);
    $this->space->update(['is_active' => false]);

    expect(fn () => $this->service->book($this->user, $stale, ($this->at)(10), ($this->at)(11)))
        ->toThrow(InvalidBookingException::class);
});

it('cancels a confirmed booking only once', function () {
    $booking = $this->service->book($this->user, $this->space, ($this->at)(10), ($this->at)(11));

    $cancelled = $this->service->cancel($booking);

    expect($cancelled->status)->toBe(BookingStatus::Cancelled)
        ->and($cancelled->cancelled_at?->toDateTimeString())->toBe('2026-12-07 09:15:00')
        ->and(fn () => $this->service->cancel($booking))->toThrow(InvalidBookingException::class, 'Only confirmed');
});

it('renders a clash as 409 for JSON clients and a form error for browsers', function () {
    $exception = new SlotUnavailableException;

    $json = $exception->render(Request::create('/spaces/1/bookings', 'POST', server: ['HTTP_ACCEPT' => 'application/json']));
    $html = $exception->render(Request::create('/spaces/1/bookings', 'POST'));

    expect($json->getStatusCode())->toBe(409)
        ->and($json->getData(true))->toBe(['message' => $exception->getMessage()])
        ->and($html->isRedirect())->toBeTrue()
        ->and(session('errors')->first('starts_at'))->toBe($exception->getMessage());
});
