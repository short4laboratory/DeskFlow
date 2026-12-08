<?php

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Bookings\Pages\CreateBooking;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Models\Booking;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-07 09:15'));
    $this->actingAs(User::factory()->admin()->create());
    $this->member = User::factory()->create();
    $this->space = Space::factory()->create([
        'hourly_rate_cents' => 4500,
        'opens_at' => '08:00:00',
        'closes_at' => '20:00:00',
    ]);
});

function adminBooking(Space $space, User $user, string $start, string $end): Booking
{
    return Booking::factory()->for($space)->for($user)
        ->between(CarbonImmutable::parse($start), CarbonImmutable::parse($end))
        ->create();
}

it('opens on upcoming bookings, with tabs for past and cancelled ones', function () {
    $upcoming = adminBooking($this->space, $this->member, '2026-12-08 10:00', '2026-12-08 11:00');
    $past = adminBooking($this->space, $this->member, '2026-12-01 10:00', '2026-12-01 11:00');
    $past->update(['status' => BookingStatus::Completed]);
    $cancelled = adminBooking($this->space, $this->member, '2026-12-09 10:00', '2026-12-09 11:00');
    $cancelled->update(['status' => BookingStatus::Cancelled]);

    Livewire::test(ListBookings::class)
        ->assertCanSeeTableRecords([$upcoming])
        ->assertCanNotSeeTableRecords([$past, $cancelled])
        ->set('activeTab', 'past')
        ->assertCanSeeTableRecords([$past])
        ->assertCanNotSeeTableRecords([$upcoming, $cancelled])
        ->set('activeTab', 'cancelled')
        ->assertCanSeeTableRecords([$cancelled]);
});

it('books on a member’s behalf through the booking service', function () {
    Livewire::test(CreateBooking::class)
        ->fillForm([
            'user_id' => $this->member->id,
            'space_id' => $this->space->id,
            'date' => '2026-12-08',
            'start_hour' => 10,
            'hours' => 2,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $booking = Booking::sole();

    expect($booking->user->is($this->member))->toBeTrue()
        ->and($booking->starts_at->toDateTimeString())->toBe('2026-12-08 10:00:00')
        ->and($booking->ends_at->toDateTimeString())->toBe('2026-12-08 12:00:00')
        ->and($booking->total_amount_cents)->toBe(9000)
        ->and($booking->reference_code)->toStartWith('DF-');
});

it('refuses to double-book from the admin panel', function () {
    adminBooking($this->space, User::factory()->create(), '2026-12-08 11:00', '2026-12-08 12:00');

    Livewire::test(CreateBooking::class)
        ->fillForm([
            'user_id' => $this->member->id,
            'space_id' => $this->space->id,
            'date' => '2026-12-08',
            'start_hour' => 10,
            'hours' => 2,
        ])
        ->call('create')
        ->assertNotified('Booking not created');

    expect(Booking::count())->toBe(1);
});

it('applies opening hours to admin bookings too', function () {
    Livewire::test(CreateBooking::class)
        ->fillForm([
            'user_id' => $this->member->id,
            'space_id' => $this->space->id,
            'date' => '2026-12-08',
            'start_hour' => 19,
            'hours' => 3,
        ])
        ->call('create')
        ->assertNotified('Booking not created');

    expect(Booking::count())->toBe(0);
});

it('cancels a booking from the table', function () {
    $booking = adminBooking($this->space, $this->member, '2026-12-08 10:00', '2026-12-08 11:00');

    Livewire::test(ListBookings::class)
        ->callAction(TestAction::make('cancel')->table($booking))
        ->assertNotified("Booking {$booking->reference_code} cancelled");

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
});

it('offers cancel until a booking ends, even inside the member cutoff', function () {
    $startsSoon = adminBooking($this->space, $this->member, '2026-12-07 10:00', '2026-12-07 11:00');
    $inProgress = adminBooking($this->space, $this->member, '2026-12-07 09:00', '2026-12-07 10:00');

    Livewire::test(ListBookings::class)
        ->assertActionVisible(TestAction::make('cancel')->table($startsSoon))
        ->assertActionVisible(TestAction::make('cancel')->table($inProgress));

    $ended = adminBooking($this->space, $this->member, '2026-12-07 08:00', '2026-12-07 09:00');

    Livewire::test(ListBookings::class)
        ->set('activeTab', 'past')
        ->assertActionHidden(TestAction::make('cancel')->table($ended));
});

it('shows a booking with its member and cancel button', function () {
    $booking = adminBooking($this->space, $this->member, '2026-12-08 10:00', '2026-12-08 11:00');

    Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
        ->assertSee($booking->reference_code)
        ->assertSee($this->member->email)
        ->assertActionVisible('cancel');
});

it('has no way to edit or delete bookings', function () {
    $booking = adminBooking($this->space, $this->member, '2026-12-08 10:00', '2026-12-08 11:00');

    expect(BookingResource::getPages())->not->toHaveKey('edit')
        ->and(BookingResource::canEdit($booking))->toBeFalse()
        ->and(BookingResource::canDelete($booking))->toBeFalse();
});
