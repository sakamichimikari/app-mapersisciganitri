<?php

namespace App\Filament\Resources\Students\Pages;

use App\Filament\Resources\Students\Pages\Concerns\SyncsClassroom;
use App\Filament\Resources\Students\StudentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStudent extends CreateRecord
{
    use SyncsClassroom;

    protected static string $resource = StudentResource::class;

    protected function afterCreate(): void
    {
        $this->syncClassroom($this->getRecord());
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
