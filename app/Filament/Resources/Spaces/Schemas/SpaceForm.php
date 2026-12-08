<?php

namespace App\Filament\Resources\Spaces\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class SpaceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, Set $set): void {
                                // Only suggest a slug for new spaces; changing it later would break shared links.
                                if ($operation === 'create') {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->alphaDash()
                            ->unique(ignoreRecord: true)
                            ->helperText('Used in the page address: /spaces/your-slug'),
                        Textarea::make('description')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),
                        TextInput::make('capacity')
                            ->required()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(500)
                            ->suffix('people'),
                        TextInput::make('hourly_rate_cents')
                            ->label('Hourly rate')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->step(0.01)
                            ->prefix('$')
                            // Stored in cents, edited in dollars.
                            ->formatStateUsing(fn (mixed $state): ?string => $state === null ? null : number_format((int) $state / 100, 2, '.', ''))
                            ->dehydrateStateUsing(fn (mixed $state): int => (int) round((float) $state * 100)),
                    ]),

                Section::make('Availability')
                    ->columns(3)
                    ->schema([
                        TimePicker::make('opens_at')
                            ->label('Opens at')
                            ->required()
                            ->seconds(false)
                            ->default('08:00'),
                        TimePicker::make('closes_at')
                            ->label('Closes at')
                            ->required()
                            ->seconds(false)
                            ->default('20:00')
                            ->after('opens_at'),
                        Toggle::make('is_active')
                            ->label('Accepting bookings')
                            ->default(true)
                            ->inline(false)
                            ->helperText('Turn off to hide the space and stop new bookings. Existing bookings are kept.'),
                    ]),

                Section::make('Amenities')
                    ->schema([
                        CheckboxList::make('amenities')
                            ->hiddenLabel()
                            ->relationship('amenities', 'name')
                            ->columns(4),
                    ]),
            ]);
    }
}
