<?php

namespace App\Data;

use Carbon\CarbonImmutable;
use JsonSerializable;

/**
 * One bookable hour of a space on a given day.
 */
final readonly class TimeSlot implements JsonSerializable
{
    public function __construct(
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public bool $isBooked,
        public bool $isPast,
    ) {}

    public function isAvailable(): bool
    {
        return ! $this->isBooked && ! $this->isPast;
    }

    /**
     * @return array{starts_at: string, ends_at: string, label: string, end_label: string, available: bool, reason: 'booked'|'past'|null}
     */
    public function jsonSerialize(): array
    {
        return [
            'starts_at' => $this->startsAt->toIso8601String(),
            'ends_at' => $this->endsAt->toIso8601String(),
            'label' => $this->startsAt->format('H:i'),
            'end_label' => $this->endsAt->format('H:i'),
            'available' => $this->isAvailable(),
            'reason' => match (true) {
                $this->isBooked => 'booked',
                $this->isPast => 'past',
                default => null,
            },
        ];
    }
}
