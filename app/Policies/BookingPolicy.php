<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Space;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Config;

class BookingPolicy
{
    /**
     * Owners and admins can see a booking (and download its calendar file).
     */
    public function view(User $user, Booking $booking): Response
    {
        return $user->isAdmin() || $booking->user()->is($user)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Whether the user may book this space at all. Whether the requested hours are bookable
     * (opening hours, on the hour, not in the past, free) is enforced by the BookingService.
     */
    public function create(User $user, Space $space): Response
    {
        return $space->is_active
            ? Response::allow()
            : Response::deny('This space is not currently accepting bookings.');
    }

    /**
     * Members can cancel their own confirmed bookings until the cutoff before the start time.
     * Admins can cancel any confirmed booking that has not ended yet.
     */
    public function cancel(User $user, Booking $booking): Response
    {
        if (! $user->isAdmin() && ! $booking->user()->is($user)) {
            return Response::denyAsNotFound();
        }

        if ($booking->status !== BookingStatus::Confirmed) {
            return Response::deny('Only confirmed bookings can be cancelled.');
        }

        if ($booking->ends_at <= now()) {
            return Response::deny('This booking has already ended.');
        }

        if ($user->isAdmin()) {
            return Response::allow();
        }

        $cutoffHours = Config::integer('deskflow.cancellation_cutoff_hours');

        return now()->addHours($cutoffHours) < $booking->starts_at
            ? Response::allow()
            : Response::deny(sprintf('Bookings can only be cancelled up to %d hours before they start.', $cutoffHours));
    }
}
