<?php

namespace App\Filament\Resources\Students\Pages;

use App\Audit\AuditLogger;
use App\Auth\SudoMode;
use App\Filament\Resources\Students\StudentResource;
use App\Models\Student;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewStudent extends ViewRecord
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // NIK/KK utuh hanya untuk yang berizin, setelah konfirmasi identitas, dan tercatat (06 §3–4).
            SudoMode::guard(
                Action::make('revealNik')
                    ->label('Tampilkan NIK & No. KK')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->visible(fn (Student $record): bool => Filament::auth()->user()->can('viewNik', $record))
                    ->modalHeading('Data kependudukan')
                    ->modalDescription('Tampilan ini tercatat di riwayat aktivitas. Jangan difoto atau dibagikan.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(function (Student $record) {
                        app(AuditLogger::class)->record('student.nik_viewed', $record);

                        return view('filament.students.reveal-nik', ['student' => $record]);
                    }),
            ),
            EditAction::make(),
        ];
    }
}
