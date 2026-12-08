<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Config;

/**
 * 40 bookings spread from three weeks ago to two weeks ahead, with no two bookings overlapping
 * in the same space. Statuses follow the clock: finished bookings are completed, and about one
 * in ten is cancelled.
 */
class BookingSeeder extends Seeder
{
    private const TOTAL = 40;

    /**
     * Intervals already taken, per space id.
     *
     * @var array<int, list<array{0: CarbonImmutable, 1: CarbonImmutable}>>
     */
    private array $taken = [];

    private int $created = 0;

    public function run(): void
    {
        $spaces = Space::active()->get();
        $member = User::where('email', Config::string('deskflow.demo_users.member'))->firstOrFail();
        $others = User::where('id', '!=', $member->id)->where('role', 'member')->get();

        // Don't collide with anything already in the database.
        Booking::blocking()->get()->each(function (Booking $booking): void {
            $this->taken[$booking->space_id][] = [$booking->starts_at, $booking->ends_at];
        });

        $today = CarbonImmutable::today();

        // The demo member always has something to show on "My bookings".
        $this->place($member, $spaces, $today->addDays(1), BookingStatus::Confirmed);
        $this->place($member, $spaces, $today->addDays(3), BookingStatus::Confirmed);
        $this->place($member, $spaces, $today->addDays(8), BookingStatus::Confirmed);
        $this->place($member, $spaces, $today->addDays(5), BookingStatus::Cancelled);
        $this->place($member, $spaces, $today->subDays(4), BookingStatus::Completed);
        $this->place($member, $spaces, $today->subDays(12), BookingStatus::Completed);

        for ($attempt = 0; $this->created < self::TOTAL && $attempt < 1000; $attempt++) {
            $day = $today->addDays(fake()->numberBetween(-21, 14));

            $this->place($others->random(), $spaces, $day, fake()->boolean(10) ? BookingStatus::Cancelled : null);
        }
    }

    /**
     * Try a few random spaces and times on the given day until one is free.
     *
     * @param  Collection<int, Space>  $spaces
     */
    private function place(User $user, Collection $spaces, CarbonImmutable $day, ?BookingStatus $status = null): void
    {
        for ($try = 0; $try < 20; $try++) {
            /** @var Space $space */
            $space = $spaces->random();
            $hours = fake()->numberBetween(1, 3);

            // Same slot rules as AvailabilityService: start on the hour, end by closing time.
            $firstHour = $day->setTimeFromTimeString($space->opens_at)->ceilHour()->hour;
            $lastStartHour = $day->setTimeFromTimeString($space->closes_at)->hour - $hours;

            if ($lastStartHour < $firstHour) {
                continue;
            }

            $start = $day->setTime(fake()->numberBetween($firstHour, $lastStartHour), 0);
            $end = $start->addHours($hours);

            if ($this->isTaken($space, $start, $end)) {
                continue;
            }

            $status ??= $end <= now() ? BookingStatus::Completed : BookingStatus::Confirmed;

            Booking::factory()->create([
                'user_id' => $user->id,
                'space_id' => $space->id,
                'starts_at' => $start,
                'ends_at' => $end,
                'status' => $status,
                'cancelled_at' => $status === BookingStatus::Cancelled ? $start->subDays(fake()->numberBetween(1, 3)) : null,
            ]);

            $this->taken[$space->id][] = [$start, $end];
            $this->created++;

            return;
        }
    }

    private function isTaken(Space $space, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        foreach ($this->taken[$space->id] ?? [] as [$takenStart, $takenEnd]) {
            if ($takenStart < $end && $takenEnd > $start) {
                return true;
            }
        }

        return false;
    }
}
