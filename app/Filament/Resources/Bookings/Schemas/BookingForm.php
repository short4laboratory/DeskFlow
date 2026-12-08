<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Models\Space;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Only used to create bookings on a member's behalf. The fields don't map 1:1 to columns:
 * CreateBooking turns date + start hour + duration into a BookingService::book() call.
 */
class BookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('New booking')
                    ->description('Booked through the same checks as the member site: opening hours, whole hours, and no overlaps.')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label('Member')
                            ->options(fn (): array => User::orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->required(),
                        Select::make('space_id')
                            ->label('Space')
                            ->options(fn (): array => Space::active()->orderBy('name')->pluck('name', 'id')->all())
                            ->required()
                            ->live()
                            ->helperText(function (Get $get): ?string {
                                $spaceId = $get('space_id');
                                $space = is_numeric($spaceId) ? Space::find((int) $spaceId) : null;

                                return $space === null ? null : sprintf(
                                    'Open %s–%s · $%s per hour',
                                    substr($space->opens_at, 0, 5),
                                    substr($space->closes_at, 0, 5),
                                    number_format($space->hourly_rate_cents / 100, 2),
                                );
                            }),
                        DatePicker::make('date')
                            ->required()
                            ->minDate(today())
                            ->default(today()->addDay()),
                        Select::make('start_hour')
                            ->label('Start time')
                            ->options(collect(range(0, 23))->mapWithKeys(fn (int $hour) => [$hour => sprintf('%02d:00', $hour)])->all())
                            ->default(9)
                            ->required(),
                        Select::make('hours')
                            ->label('Duration')
                            ->options(collect(range(1, 12))->mapWithKeys(fn (int $hours) => [$hours => $hours === 1 ? '1 hour' : "{$hours} hours"])->all())
                            ->default(1)
                            ->required(),
                    ]),
            ]);
    }
}
