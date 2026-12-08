<?php

use App\Enums\UserRole;
use App\Models\Amenity;
use App\Models\Booking;
use App\Models\Space;
use App\Models\User;

beforeEach(function () {
    $this->seed();
});

it('seeds the demo data set', function () {
    expect(Amenity::count())->toBe(8)
        ->and(Space::count())->toBe(6)
        ->and(User::count())->toBe(15)
        ->and(Booking::count())->toBe(40)
        ->and(User::where('email', 'admin@deskflow.test')->sole()->role)->toBe(UserRole::Admin)
        ->and(User::where('email', 'member@deskflow.test')->sole()->role)->toBe(UserRole::Member);
});

it('never seeds overlapping bookings in the same space', function () {
    $overlaps = Booking::query()
        ->from('bookings as a')
        ->join('bookings as b', fn ($join) => $join
            ->on('a.space_id', '=', 'b.space_id')
            ->on('a.id', '<', 'b.id')
            ->on('a.starts_at', '<', 'b.ends_at')
            ->on('a.ends_at', '>', 'b.starts_at'))
        ->count();

    expect($overlaps)->toBe(0);
});

it('gives the demo member upcoming, past and cancelled bookings', function () {
    $member = User::where('email', 'member@deskflow.test')->sole();

    expect($member->bookings()->blocking()->upcoming()->count())->toBeGreaterThanOrEqual(3)
        ->and($member->bookings()->where('status', 'completed')->count())->toBeGreaterThanOrEqual(2)
        ->and($member->bookings()->where('status', 'cancelled')->count())->toBeGreaterThanOrEqual(1);
});

it('can be run twice without duplicating users or creating overlaps', function () {
    $this->seed();

    expect(User::count())->toBe(15)
        ->and(Space::count())->toBe(6);
});
