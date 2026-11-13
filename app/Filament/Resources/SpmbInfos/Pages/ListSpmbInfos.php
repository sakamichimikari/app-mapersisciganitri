<?php

namespace App\Filament\Resources\SpmbInfos\Pages;

use App\Filament\Resources\SpmbInfos\SpmbInfoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSpmbInfos extends ListRecords
{
    protected static string $resource = SpmbInfoResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah tahun ajaran')];
    }
}
