<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingException;
use App\Exceptions\SlotUnavailableException;
use App\Jobs\SendBookingConfirmation;
use App\Models\Booking;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

final class BookingService
{
    /**
     * Reserve a space for [$startsAt, $endsAt) or fail without writing anything.
     *
     * Double-booking prevention: the space row is locked (SELECT ... FOR UPDATE) for the whole
     * transaction, so concurrent requests for the same space queue behind each other and each one
     * sees every booking committed before it. On SQLite, which has no row locks, the connection's
     * IMMEDIATE transaction mode gives the same guarantee by taking the database write lock at BEGIN.
     *
     * On success the confirmation email (with .ics) is queued. Every way of booking (member site,
     * admin panel) goes through here, so every booking gets one.
     *
     * @throws InvalidBookingException when the request breaks a booking rule
     * @throws SlotUnavailableException when the time overlaps a confirmed booking
     */
    public function book(User $user, Space $space, CarbonInterface $startsAt, CarbonInterface $endsAt): Booking
    {
        $startsAt = CarbonImmutable::instance($startsAt);
        $endsAt = CarbonImmutable::instance($endsAt);

        $this->ensureValidWindow($startsAt, $endsAt);

        $booking = DB::transaction(function () use ($user, $space, $startsAt, $endsAt): Booking {
            // Re-read the space under lock: it may have been deactivated or had its hours changed.
            $space = Space::whereKey($space->getKey())->lockForUpdate()->firstOrFail();

            $this->ensureSpaceAcceptsBooking($space, $startsAt, $endsAt);

            $clashes = Booking::whereBelongsTo($space)
                ->blocking()
                ->overlapping($startsAt, $endsAt)
                ->exists();

            if ($clashes) {
                throw new SlotUnavailableException;
            }

            return $space->bookings()->create([
                'user_id' => $user->getKey(),
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'total_amount_cents' => $space->priceForMinutes((int) $startsAt->diffInMinutes($endsAt)),
                'status' => BookingStatus::Confirmed,
            ]);
        }, attempts: 3);

        // afterCommit: if a caller wrapped this in its own transaction, the job waits for that
        // to commit too (and is dropped if it rolls back), so a worker never sees a missing booking.
        SendBookingConfirmation::dispatch($booking)->afterCommit();

        return $booking;
    }

    /**
     * Cancel a confirmed booking, freeing its slot. Who may cancel, and how late, is the policy's job.
     *
     * @throws InvalidBookingException when the booking is not confirmed
     */
    public function cancel(Booking $booking): Booking
    {
        // Conditional update so two simultaneous cancels can't both "succeed".
        $updated = Booking::whereKey($booking->getKey())
            ->where('status', BookingStatus::Confirmed)
            ->update([
                'status' => BookingStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

        if ($updated === 0) {
            throw InvalidBookingException::notCancellable();
        }

        return $booking->refresh();
    }

    private function ensureValidWindow(CarbonImmutable $startsAt, CarbonImmutable $endsAt): void
    {
        if ($endsAt <= $startsAt) {
            throw InvalidBookingException::endsBeforeStart();
        }

        if (! $this->isOnTheHour($startsAt) || ! $this->isOnTheHour($endsAt)) {
            throw InvalidBookingException::notOnTheHour();
        }

        if ($startsAt <= CarbonImmutable::now()) {
            throw InvalidBookingException::inThePast();
        }
    }

    private function ensureSpaceAcceptsBooking(Space $space, CarbonImmutable $startsAt, CarbonImmutable $endsAt): void
    {
        if (! $space->is_active) {
            throw InvalidBookingException::spaceInactive();
        }

        $opensAt = $startsAt->setTimeFromTimeString($space->opens_at);
        $closesAt = $startsAt->setTimeFromTimeString($space->closes_at);

        if ($startsAt < $opensAt || $endsAt > $closesAt) {
            throw InvalidBookingException::outsideOperatingHours($space);
        }
    }

    private function isOnTheHour(CarbonImmutable $time): bool
    {
        return $time->minute === 0 && $time->second === 0 && $time->microsecond === 0;
    }
}
