<?php

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

/**
 * The requested time overlaps a confirmed booking for the same space.
 */
class SlotUnavailableException extends BookingException
{
    public function __construct(string $message = 'That time slot is no longer available. Please choose another.')
    {
        parent::__construct($message);
    }

    protected function status(): int
    {
        return Response::HTTP_CONFLICT;
    }
}
