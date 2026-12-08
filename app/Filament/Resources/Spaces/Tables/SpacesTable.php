<?php

namespace App\Filament\Resources\Spaces\Tables;

use App\Filament\Resources\Spaces\Actions\DeleteSpaceAction;
use App\Models\Booking;
use App\Models\Space;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SpacesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'bookings',
                'bookings as upcoming_bookings_count' => self::upcomingBookings(...),
            ]))
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Space $record): string => '/spaces/'.$record->slug),
                TextColumn::make('capacity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('hourly_rate_cents')
                    ->label('Hourly rate')
                    ->money('USD', divideBy: 100)
                    ->sortable(),
                TextColumn::make('opens_at')
                    ->label('Hours')
                    ->formatStateUsing(fn (Space $record): string => substr($record->opens_at, 0, 5).'–'.substr($record->closes_at, 0, 5)),
                TextColumn::make('upcoming_bookings_count')
                    ->label('Upcoming bookings')
                    ->numeric()
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Accepting bookings'),
            ])
            ->defaultSort('name')
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Accepting bookings'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteSpaceAction::make(),
            ]);
    }

    /**
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    private static function upcomingBookings(Builder $query): Builder
    {
        return $query->blocking()->upcoming();
    }
}
