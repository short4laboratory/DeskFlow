<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 09:15'));
    $this->member = User::factory()->create();
    $this->space = Space::factory()->create([
        'hourly_rate_cents' => 4500,
        'opens_at' => '08:00:00',
        'closes_at' => '20:00:00',
    ]);
});

/**
 * A booking for the space between two times on Tue 8 Dec (or the given day).
 */
function bookingAt(Space $space, User $user, string $start, string $end, string $day = '2026-12-08'): Booking
{
    return Booking::factory()->for($space)->for($user)->between(
        CarbonImmutable::parse("{$day} {$start}"),
        CarbonImmutable::parse("{$day} {$end}"),
    )->create();
}

describe('booking a space', function () {
    it('sends guests to the login page', function () {
        $this->post("/spaces/{$this->space->id}/bookings", [
            'starts_at' => '2026-12-08T10:00:00+00:00',
            'ends_at' => '2026-12-08T11:00:00+00:00',
        ])->assertRedirect(route('login'));

        expect(Booking::count())->toBe(0);
    });

    it('books the selected hours and goes to my bookings', function () {
        $this->actingAs($this->member)
            ->post("/spaces/{$this->space->id}/bookings", [
                'starts_at' => '2026-12-08T10:00:00+00:00',
                'ends_at' => '2026-12-08T12:00:00+00:00',
            ])
            ->assertRedirect(route('bookings.index'))
            ->assertInertiaFlash('toast.type', 'success');

        $booking = Booking::sole();

        expect($booking->user->is($this->member))->toBeTrue()
            ->and($booking->starts_at->toDateTimeString())->toBe('2026-12-08 10:00:00')
            ->and($booking->total_amount_cents)->toBe(9000);
    });

    it('converts times sent with another UTC offset to app time', function () {
        $this->actingAs($this->member)->post("/spaces/{$this->space->id}/bookings", [
            'starts_at' => '2026-12-08T11:00:00+01:00',
            'ends_at' => '2026-12-08T12:00:00+01:00',
        ]);

        expect(Booking::sole()->starts_at->toDateTimeString())->toBe('2026-12-08 10:00:00');
    });

    it('sends the member back to the slot picker when the slot was just taken', function () {
        bookingAt($this->space, User::factory()->create(), '10:00', '11:00');
        $showPage = route('spaces.show', [$this->space, 'date' => '2026-12-08']);

        $this->actingAs($this->member)
            ->from($showPage)
            ->post("/spaces/{$this->space->id}/bookings", [
                'starts_at' => '2026-12-08T10:00:00+00:00',
                'ends_at' => '2026-12-08T11:00:00+00:00',
            ])
            ->assertRedirect($showPage)
            ->assertSessionHasErrors(['starts_at' => 'That time slot is no longer available. Please choose another.']);

        expect(Booking::count())->toBe(1);
    });

    it('answers API clients with 409 Conflict for a taken slot', function () {
        bookingAt($this->space, User::factory()->create(), '10:00', '11:00');

        $this->actingAs($this->member)
            ->postJson("/spaces/{$this->space->id}/bookings", [
                'starts_at' => '2026-12-08T10:00:00+00:00',
                'ends_at' => '2026-12-08T11:00:00+00:00',
            ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'That time slot is no longer available. Please choose another.');
    });

    it('shows booking rule violations as form errors', function () {
        $this->actingAs($this->member)
            ->post("/spaces/{$this->space->id}/bookings", [
                'starts_at' => '2026-12-08T10:30:00+00:00',
                'ends_at' => '2026-12-08T11:30:00+00:00',
            ])
            ->assertSessionHasErrors(['starts_at' => 'Bookings must start and end on the hour.']);
    });

    it('validates the input shape', function () {
        $this->actingAs($this->member)
            ->post("/spaces/{$this->space->id}/bookings", ['starts_at' => 'next tuesday-ish'])
            ->assertSessionHasErrors(['starts_at', 'ends_at']);

        expect(Booking::count())->toBe(0);
    });

    it('refuses bookings for inactive spaces', function () {
        $space = Space::factory()->inactive()->create();

        $this->actingAs($this->member)
            ->post("/spaces/{$space->id}/bookings", [
                'starts_at' => '2026-12-08T10:00:00+00:00',
                'ends_at' => '2026-12-08T11:00:00+00:00',
            ])
            ->assertForbidden();
    });
});

describe('my bookings', function () {
    it('requires login', function () {
        $this->get('/bookings')->assertRedirect(route('login'));
    });

    it('lists only my bookings, split into upcoming and history', function () {
        $later = bookingAt($this->space, $this->member, '14:00', '15:00', '2026-12-10');
        $sooner = bookingAt($this->space, $this->member, '10:00', '11:00');
        bookingAt($this->space, $this->member, '12:00', '13:00')->update(['status' => BookingStatus::Cancelled]);
        bookingAt($this->space, $this->member, '10:00', '11:00', '2026-12-01')->update(['status' => BookingStatus::Completed]);
        bookingAt($this->space, User::factory()->create(), '16:00', '17:00');

        $this->actingAs($this->member)
            ->get('/bookings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('bookings/index')
                ->has('upcoming', 2)
                ->where('upcoming.0.reference_code', $sooner->reference_code)
                ->where('upcoming.1.reference_code', $later->reference_code)
                ->where('upcoming.0.start_label', '10:00')
                ->where('upcoming.0.can_cancel', true)
                ->where('upcoming.0.cancel_blocked_reason', null)
                ->has('history', 2)
                ->where('history.0.status', 'cancelled')
                ->where('history.1.status', 'completed'));
    });

    it('explains why a booking that starts soon can no longer be cancelled', function () {
        bookingAt($this->space, $this->member, '10:00', '11:00', '2026-12-07');

        $this->actingAs($this->member)
            ->get('/bookings')
            ->assertInertia(fn (Assert $page) => $page
                ->where('upcoming.0.can_cancel', false)
                ->where('upcoming.0.cancel_blocked_reason', 'Bookings can only be cancelled up to 2 hours before they start.'));
    });
});

describe('cancelling', function () {
    it('lets members cancel their own upcoming booking', function () {
        $booking = bookingAt($this->space, $this->member, '10:00', '11:00');

        $this->actingAs($this->member)
            ->from('/bookings')
            ->patch("/bookings/{$booking->id}/cancel")
            ->assertRedirect('/bookings')
            ->assertInertiaFlash('toast.message', "Booking {$booking->reference_code} has been cancelled.");

        expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
    });

    it('stops members cancelling inside the cutoff window', function () {
        $booking = bookingAt($this->space, $this->member, '11:00', '12:00', '2026-12-07');

        $this->actingAs($this->member)->patch("/bookings/{$booking->id}/cancel")->assertForbidden();

        expect($booking->fresh()->status)->toBe(BookingStatus::Confirmed);
    });

    it("hides other members' bookings", function () {
        $booking = bookingAt($this->space, User::factory()->create(), '10:00', '11:00');

        $this->actingAs($this->member)->patch("/bookings/{$booking->id}/cancel")->assertNotFound();

        expect($booking->fresh()->status)->toBe(BookingStatus::Confirmed);
    });

    it('lets admins cancel any upcoming booking, even inside the cutoff', function () {
        $booking = bookingAt($this->space, $this->member, '10:00', '11:00', '2026-12-07');

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/bookings/{$booking->id}/cancel")
            ->assertRedirect();

        expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
    });

    it('cannot cancel the same booking twice', function () {
        $booking = bookingAt($this->space, $this->member, '10:00', '11:00');
        $booking->update(['status' => BookingStatus::Cancelled]);

        $this->actingAs($this->member)->patch("/bookings/{$booking->id}/cancel")->assertForbidden();
    });
});
