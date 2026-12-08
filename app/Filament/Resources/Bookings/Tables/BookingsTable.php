<?php

namespace App\Filament\Resources\Bookings\Tables;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\Actions\CancelBookingAction;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Models\Booking;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user:id,name,email', 'space:id,name']))
            ->columns([
                TextColumn::make('reference_code')
                    ->label('Reference')
                    ->fontFamily(FontFamily::Mono)
                    ->searchable()
                    ->copyable(),
                TextColumn::make('user.name')
                    ->label('Member')
                    ->description(fn (Booking $record): string => $record->user->email)
                    ->searchable(['name', 'email']),
                TextColumn::make('space.name')
                    ->label('Space'),
                TextColumn::make('starts_at')
                    ->label('When')
                    ->date('D j M Y')
                    ->description(fn (Booking $record): string => $record->starts_at->format('H:i').'–'.$record->ends_at->format('H:i'))
                    ->sortable(),
                TextColumn::make('total_amount_cents')
                    ->label('Total')
                    ->money('USD', divideBy: 100)
                    ->sortable(),
                TextColumn::make('status')
                    ->badge(),
            ])
            // Upcoming: soonest first. Everything else: most recent first.
            ->defaultSort('starts_at', fn (ListBookings $livewire): string => $livewire->activeTab === 'upcoming' ? 'asc' : 'desc')
            ->filters([
                SelectFilter::make('space')
                    ->relationship('space', 'name'),
                SelectFilter::make('status')
                    ->options(BookingStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
                CancelBookingAction::make(),
            ]);
    }
}
