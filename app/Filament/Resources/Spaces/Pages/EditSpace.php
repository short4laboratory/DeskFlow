<?php

namespace App\Filament\Resources\Spaces\Pages;

use App\Filament\Resources\Spaces\Actions\DeleteSpaceAction;
use App\Filament\Resources\Spaces\SpaceResource;
use Filament\Resources\Pages\EditRecord;

class EditSpace extends EditRecord
{
    protected static string $resource = SpaceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteSpaceAction::make(),
        ];
    }
}
