<?php

namespace App\Services;

use App\Data\TimeSlot;
use App\Models\Booking;
use App\Models\Space;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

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
        $window = $this->bookableWindow($space, $date);

        if ($window === null) {
            return [];
        }

        $bookings = Booking::whereBelongsTo($space)
            ->blocking()
            ->overlapping(...$window)
            ->get(['starts_at', 'ends_at']);

        return $this->buildSlots(...$window, bookings: $bookings);
    }

    /**
     * How many bookable slots each space has left on the given date, using one bookings query in total.
     *
     * @param  Collection<int, Space>  $spaces
     * @return array<int, int> open slot count keyed by space id
     */
    public function openSlotCounts(Collection $spaces, CarbonInterface $date): array
    {
        $day = CarbonImmutable::instance($date)->startOfDay();

        $bookingsBySpace = Booking::whereIn('space_id', $spaces->modelKeys())
            ->blocking()
            ->overlapping($day, $day->addDay())
            ->get(['space_id', 'starts_at', 'ends_at'])
            ->groupBy('space_id');

        $counts = [];

        foreach ($spaces as $space) {
            $window = $this->bookableWindow($space, $day);

            $counts[$space->id] = $window === null ? 0 : count(array_filter(
                $this->buildSlots(...$window, bookings: $bookingsBySpace->get($space->id, new Collection)),
                fn (TimeSlot $slot) => $slot->isAvailable(),
            ));
        }

        return $counts;
    }

    /**
     * First slot start and closing time on the date, or null when the space takes no bookings that day.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    private function bookableWindow(Space $space, CarbonInterface $date): ?array
    {
        if (! $space->is_active) {
            return null;
        }

        $day = CarbonImmutable::instance($date)->startOfDay();
        $opensAt = $day->setTimeFromTimeString($space->opens_at)->ceilHour();
        $closesAt = $day->setTimeFromTimeString($space->closes_at);

        return $closesAt > $opensAt ? [$opensAt, $closesAt] : null;
    }

    /**
     * @param  Collection<int, Booking>  $bookings  confirmed bookings overlapping the window
     * @return list<TimeSlot>
     */
    private function buildSlots(CarbonImmutable $opensAt, CarbonImmutable $closesAt, Collection $bookings): array
    {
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
