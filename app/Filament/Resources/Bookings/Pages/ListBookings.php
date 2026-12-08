<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New booking'),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'upcoming' => Tab::make('Upcoming')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', BookingStatus::Confirmed)->where('ends_at', '>', now()))
                ->badge(fn (): int => Booking::where('status', BookingStatus::Confirmed)->where('ends_at', '>', now())->count()),
            'past' => Tab::make('Past')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', '!=', BookingStatus::Cancelled)->where('ends_at', '<=', now())),
            'cancelled' => Tab::make('Cancelled')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', BookingStatus::Cancelled)),
            'all' => Tab::make('All'),
        ];
    }
}
