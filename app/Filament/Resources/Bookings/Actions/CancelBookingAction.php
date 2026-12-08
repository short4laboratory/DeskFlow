<?php

namespace App\Filament\Resources\Bookings\Actions;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Services\BookingService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/**
 * Admin cancellation, shared by the bookings table and the booking page. Visibility follows
 * BookingPolicy::cancel, so admins can cancel any confirmed booking until it ends.
 */
class CancelBookingAction
{
    public static function make(): Action
    {
        return Action::make('cancel')
            ->label('Cancel')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Booking $record): bool => Gate::allows('cancel', $record))
            ->requiresConfirmation()
            ->modalHeading(fn (Booking $record): string => "Cancel booking {$record->reference_code}?")
            ->modalDescription(fn (Booking $record): string => sprintf(
                '%s’s booking of %s on %s will be cancelled and the time freed up for others.',
                $record->user->name,
                $record->space->name,
                $record->starts_at->format('D j M, H:i'),
            ))
            ->modalSubmitActionLabel('Cancel booking')
            ->action(function (Booking $record): void {
                try {
                    app(BookingService::class)->cancel($record);
                } catch (BookingException $exception) {
                    Notification::make()->danger()->title('Booking not cancelled')->body($exception->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title("Booking {$record->reference_code} cancelled")->send();
            });
    }
}
