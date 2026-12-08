<?php

namespace App\Filament\Resources\Spaces\Actions;

use App\Models\Space;
use Filament\Actions\DeleteAction;

/**
 * Spaces with bookings can't be deleted (the bookings table restricts it, and the history matters
 * for revenue). The button stays visible but disabled, and says what to do instead.
 */
class DeleteSpaceAction
{
    public static function make(): DeleteAction
    {
        return DeleteAction::make()
            ->disabled(fn (Space $record): bool => self::hasBookings($record))
            ->tooltip(fn (Space $record): ?string => self::hasBookings($record)
                ? 'This space has bookings, so it can’t be deleted. Turn off “Accepting bookings” instead.'
                : null);
    }

    private static function hasBookings(Space $record): bool
    {
        // The table preloads bookings_count; the edit page doesn't.
        return isset($record->bookings_count)
            ? $record->bookings_count > 0
            : $record->bookings()->exists();
    }
}
