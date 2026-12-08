<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum BookingStatus: string implements HasColor, HasLabel
{
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Confirmed',
            self::Cancelled => 'Cancelled',
            self::Completed => 'Completed',
        };
    }

    /**
     * Whether a booking in this status occupies its time slot.
     */
    public function blocksSlot(): bool
    {
        return $this === self::Confirmed;
    }

    /**
     * Whether a booking in this status counts towards revenue (cancellations are not charged).
     */
    public function earnsRevenue(): bool
    {
        return $this !== self::Cancelled;
    }

    /**
     * @return list<self>
     */
    public static function revenueEarning(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status) => $status->earnsRevenue()));
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Confirmed => 'success',
            self::Cancelled => 'danger',
            self::Completed => 'gray',
        };
    }
}
