<?php

namespace App\Filament\Resources\SpmbInfos\Pages;

use App\Filament\Resources\SpmbInfos\SpmbInfoResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSpmbInfo extends CreateRecord
{
    protected static string $resource = SpmbInfoResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
