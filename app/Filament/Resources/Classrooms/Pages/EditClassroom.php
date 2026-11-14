<?php

namespace App\Filament\Resources\Classrooms\Pages;

use App\Auth\SudoMode;
use App\Filament\Resources\Classrooms\ClassroomResource;
use App\Models\Classroom;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditClassroom extends EditRecord
{
    protected static string $resource = ClassroomResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // SEC-17: butuh konfirmasi identitas, dan ditolak bila kelas sudah punya absensi/penilaian
            // (FK cascade akan memusnahkannya tanpa jejak audit per baris).
            SudoMode::guard(
                DeleteAction::make()
                    ->modalDescription('Kelas yang sudah punya absensi atau nilai tidak bisa dihapus.')
                    // Tombol dimatikan bila pasti ditolak (penolakan di server tetap ada sebagai lapis kedua).
                    ->disabled(fn (Classroom $record): bool => $record->hasRecords())
                    ->tooltip(fn (Classroom $record): ?string => $record->hasRecords() ? 'Kelas ini sudah punya absensi atau nilai, jadi tidak bisa dihapus.' : null),
                function (DeleteAction $action, Classroom $record): void {
                    if ($record->hasRecords()) {
                        Notification::make()->title('Kelas tidak bisa dihapus')
                            ->body('Kelas ini sudah punya absensi atau nilai. Biarkan sebagai arsip tahun ajaran.')
                            ->danger()->send();

                        $action->cancel();
                    }
                },
            ),
        ];
    }
}
