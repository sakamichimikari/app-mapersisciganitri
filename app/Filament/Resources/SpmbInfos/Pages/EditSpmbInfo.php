<?php

namespace App\Filament\Resources\SpmbInfos\Pages;

use App\Filament\Resources\SpmbInfos\SpmbInfoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSpmbInfo extends EditRecord
{
    protected static string $resource = SpmbInfoResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
