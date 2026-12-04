<?php

namespace App\Services;

use App\Data\TimeSlot;
use App\Models\Booking;
use App\Models\Space;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class AvailabilityService
{
    /**
     * The hourly slots a space offers on the given date, each flagged as booked and/or past.
     *
     * Slots start on the hour: a space opening at 08:30 offers its first slot at 09:00, and a slot is
     * only offered if it ends by closing time. Bookings are loaded in one query for the whole day.
     *
     * @return list<TimeSlot>
     */
    public function slotsFor(Space $space, CarbonInterface $date): array
    {
        if (! $space->is_active) {
            return [];
        }

        $day = CarbonImmutable::instance($date)->startOfDay();
        $opensAt = $day->setTimeFromTimeString($space->opens_at)->ceilHour();
        $closesAt = $day->setTimeFromTimeString($space->closes_at);

        if ($closesAt <= $opensAt) {
            return [];
        }

        $bookings = Booking::whereBelongsTo($space)
            ->blocking()
            ->overlapping($opensAt, $closesAt)
            ->get(['starts_at', 'ends_at']);

        $now = CarbonImmutable::now();
        $slots = [];

        for ($start = $opensAt; $start->addHour() <= $closesAt; $start = $start->addHour()) {
            $end = $start->addHour();

            $slots[] = new TimeSlot(
                startsAt: $start,
                endsAt: $end,
                isBooked: $bookings->contains(fn (Booking $booking) => $booking->starts_at < $end && $booking->ends_at > $start),
                isPast: $start <= $now,
            );
        }

        return $slots;
    }
}
