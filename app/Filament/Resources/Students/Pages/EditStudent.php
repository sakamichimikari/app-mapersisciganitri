<?php

namespace App\Filament\Resources\Students\Pages;

use App\Auth\SudoMode;
use App\Filament\Resources\Students\Pages\Concerns\SyncsClassroom;
use App\Filament\Resources\Students\StudentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStudent extends EditRecord
{
    use SyncsClassroom;

    protected static string $resource = StudentResource::class;

    protected function afterSave(): void
    {
        $this->syncClassroom($this->getRecord());
    }

    protected function getHeaderActions(): array
    {
        return [
            // Menghapus siswa = aksi sensitif (docs 06 §3). Biasanya cukup ubah status menjadi pindah/lulus.
            SudoMode::guard(DeleteAction::make()
                ->modalDescription('Data siswa, kelas, absensi, dan nilainya akan terhapus permanen. Untuk siswa pindah atau lulus, cukup ubah statusnya.')),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
