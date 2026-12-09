<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Resources\Bookings\Actions\CancelBookingAction;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('calendar')
                ->label('Download .ics')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('gray')
                ->url(fn (Booking $record): string => route('bookings.calendar', $record)),
            CancelBookingAction::make(),
        ];
    }
}
