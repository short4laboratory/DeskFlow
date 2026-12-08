<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Space;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

/**
 * Numbers for the admin dashboard. Every method takes a half-open window [$from, $to) and
 * attributes a booking to the window its start time falls in.
 */
final class DashboardStats
{
    /**
     * Revenue from bookings that were not cancelled.
     */
    public function revenueCents(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) Booking::whereIn('status', BookingStatus::revenueEarning())
            ->where('starts_at', '>=', $from)
            ->where('starts_at', '<', $to)
            ->sum('total_amount_cents');
    }

    /**
     * Number of bookings that were not cancelled.
     */
    public function bookingCount(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return Booking::whereIn('status', BookingStatus::revenueEarning())
            ->where('starts_at', '>=', $from)
            ->where('starts_at', '<', $to)
            ->count();
    }

    /**
     * Revenue per calendar day, including days with none.
     *
     * @return array<string, int> cents keyed by Y-m-d
     */
    public function dailyRevenueCents(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $days = $this->emptyDays($from, $to, 0);

        Booking::whereIn('status', BookingStatus::revenueEarning())
            ->where('starts_at', '>=', $from)
            ->where('starts_at', '<', $to)
            ->get(['starts_at', 'total_amount_cents'])
            ->each(function (Booking $booking) use (&$days): void {
                $days[$booking->starts_at->toDateString()] += $booking->total_amount_cents;
            });

        return $days;
    }

    /**
     * Share of bookable hours across active spaces that were booked, from 0 to 1.
     *
     * Bookable hours follow the same rules as AvailabilityService: whole hours from the first
     * on-the-hour opening time until closing.
     */
    public function occupancyRate(CarbonImmutable $from, CarbonImmutable $to): float
    {
        $spaces = Space::active()->get(['id', 'opens_at', 'closes_at']);
        $days = count($this->emptyDays($from, $to, 0));

        $bookableHours = $days * $spaces->sum(function (Space $space): int {
            $day = CarbonImmutable::today();
            $opens = $day->setTimeFromTimeString($space->opens_at)->ceilHour();
            $closes = $day->setTimeFromTimeString($space->closes_at);

            return max(0, (int) floor($opens->diffInHours($closes)));
        });

        if ($bookableHours === 0) {
            return 0.0;
        }

        $bookedMinutes = Booking::whereIn('status', BookingStatus::revenueEarning())
            ->whereIn('space_id', $spaces->modelKeys())
            ->where('starts_at', '>=', $from)
            ->where('starts_at', '<', $to)
            ->get(['starts_at', 'ends_at'])
            ->sum(fn (Booking $booking): int => (int) $booking->starts_at->diffInMinutes($booking->ends_at));

        return min(1.0, $bookedMinutes / 60 / $bookableHours);
    }

    /**
     * Bookings per day, split into those that went ahead (or will) and those that were cancelled.
     *
     * @return array<string, array{booked: int, cancelled: int}> keyed by Y-m-d
     */
    public function bookingsPerDay(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $booked = $this->emptyDays($from, $to, 0);
        $cancelled = $booked;

        $bookings = Booking::where('starts_at', '>=', $from)
            ->where('starts_at', '<', $to)
            ->get(['starts_at', 'status']);

        foreach ($bookings as $booking) {
            $day = $booking->starts_at->toDateString();

            if ($booking->status->earnsRevenue()) {
                $booked[$day] = ($booked[$day] ?? 0) + 1;
            } else {
                $cancelled[$day] = ($cancelled[$day] ?? 0) + 1;
            }
        }

        $days = [];

        foreach ($booked as $day => $count) {
            $days[$day] = ['booked' => $count, 'cancelled' => $cancelled[$day] ?? 0];
        }

        return $days;
    }

    /**
     * @template T
     *
     * @param  T  $value
     * @return array<string, T>
     */
    private function emptyDays(CarbonImmutable $from, CarbonImmutable $to, mixed $value): array
    {
        $days = [];

        foreach (CarbonPeriod::create($from->startOfDay(), '1 day', $to->subSecond()->startOfDay()) as $day) {
            $days[$day->toDateString()] = $value;
        }

        return $days;
    }
}
