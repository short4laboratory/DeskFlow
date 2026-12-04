<?php

namespace App\Exceptions;

use App\Models\Space;
use Symfony\Component\HttpFoundation\Response;

/**
 * The booking request itself is not allowed, regardless of what else is booked.
 */
class InvalidBookingException extends BookingException
{
    public static function spaceInactive(): self
    {
        return new self('This space is not currently accepting bookings.');
    }

    public static function endsBeforeStart(): self
    {
        return new self('A booking must end after it starts.');
    }

    public static function notOnTheHour(): self
    {
        return new self('Bookings must start and end on the hour.');
    }

    public static function inThePast(): self
    {
        return new self('That time slot has already started.');
    }

    public static function outsideOperatingHours(Space $space): self
    {
        return new self(sprintf(
            '%s is open from %s to %s.',
            $space->name,
            substr($space->opens_at, 0, 5),
            substr($space->closes_at, 0, 5),
        ));
    }

    public static function notCancellable(): self
    {
        return new self('Only confirmed bookings can be cancelled.');
    }

    protected function status(): int
    {
        return Response::HTTP_UNPROCESSABLE_ENTITY;
    }
}
