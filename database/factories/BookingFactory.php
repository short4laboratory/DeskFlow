<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * By default the booking is confirmed, 1–3 hours long, and starts on the hour 1–14 days from now.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->addDays(fake()->numberBetween(1, 14))->setTime(fake()->numberBetween(8, 16), 0);

        return [
            'reference_code' => fake()->unique()->regexify('DF-[A-Z0-9]{6}'),
            'user_id' => User::factory(),
            'space_id' => Space::factory(),
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(fake()->numberBetween(1, 3)),
            'total_amount_cents' => fn (array $attributes) => Space::whereKey($attributes['space_id'])->firstOrFail()
                ->priceForMinutes((int) $attributes['starts_at']->diffInMinutes($attributes['ends_at'])),
            'status' => BookingStatus::Confirmed,
            'cancelled_at' => null,
        ];
    }

    public function between(CarbonInterface $startsAt, CarbonInterface $endsAt): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::Cancelled,
            'cancelled_at' => now(),
        ]);
    }

    /**
     * A booking that already happened, 1–30 days ago.
     */
    public function past(): static
    {
        return $this->state(function (array $attributes) {
            $startsAt = now()->subDays(fake()->numberBetween(1, 30))->setTime(fake()->numberBetween(8, 16), 0);

            return [
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addHours(fake()->numberBetween(1, 3)),
                'status' => BookingStatus::Completed,
            ];
        });
    }
}
