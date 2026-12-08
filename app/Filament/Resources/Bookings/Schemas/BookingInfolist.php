<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Filament\Resources\Spaces\SpaceResource;
use App\Models\Booking;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;

class BookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Booking')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('reference_code')
                            ->label('Reference')
                            ->fontFamily(FontFamily::Mono)
                            ->copyable(),
                        TextEntry::make('status')
                            ->badge(),
                        TextEntry::make('total_amount_cents')
                            ->label('Total')
                            ->money('USD', divideBy: 100),
                        TextEntry::make('space.name')
                            ->label('Space')
                            ->url(fn (Booking $record): string => SpaceResource::getUrl('edit', ['record' => $record->space])),
                        TextEntry::make('starts_at')
                            ->label('Date')
                            ->date('l j F Y'),
                        TextEntry::make('time')
                            ->label('Time')
                            ->state(fn (Booking $record): string => sprintf(
                                '%s–%s (%d h)',
                                $record->starts_at->format('H:i'),
                                $record->ends_at->format('H:i'),
                                (int) $record->starts_at->diffInHours($record->ends_at),
                            )),
                    ]),
                Section::make('Member')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('user.name')
                            ->label('Name'),
                        TextEntry::make('user.email')
                            ->label('Email')
                            ->copyable(),
                        TextEntry::make('created_at')
                            ->label('Booked at')
                            ->dateTime('j M Y, H:i'),
                        TextEntry::make('cancelled_at')
                            ->label('Cancelled at')
                            ->dateTime('j M Y, H:i')
                            ->visible(fn (Booking $record): bool => $record->cancelled_at !== null),
                    ]),
            ]);
    }
}
