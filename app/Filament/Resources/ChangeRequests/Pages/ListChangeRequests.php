<?php

namespace App\Filament\Resources\ChangeRequests\Pages;

use App\Audit\AuditLogger;
use App\Auth\SudoMode;
use App\Filament\Resources\ChangeRequests\ChangeRequestResource;
use App\Models\ChangeRequest;
use App\Support\SpreadsheetExport;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListChangeRequests extends ListRecords
{
    protected static string $resource = ChangeRequestResource::class;

    public function getSubheading(): ?string
    {
        return 'Alur: orang tua mengajukan, wali kelas memeriksa, lalu operator menyetujui. Perubahan yang disetujui perlu diinput juga ke Dapodik.';
    }

    protected function getHeaderActions(): array
    {
        return [
            // Berisi alamat & data orang tua → hanya operator, dengan konfirmasi identitas (06 §3).
            SudoMode::guard(
                Action::make('exportDapodik')
                    ->label('Ekspor untuk Dapodik')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->visible(fn () => Filament::auth()->user()->can('Approve:ChangeRequest'))
                    ->requiresConfirmation()
                    ->modalDescription('Mengunduh perubahan yang sudah disetujui tetapi belum diinput ke Dapodik, lalu menandainya "sudah diekspor". Simpan file ini baik-baik dan hapus setelah selesai diinput.')
                    ->action(function () {
                        $requests = ChangeRequest::where('status', 'disetujui')->whereNull('exported_at')->with('student')->oldest('reviewed_at')->get();

                        if ($requests->isEmpty()) {
                            Notification::make()->title('Tidak ada perubahan baru untuk Dapodik')->send();

                            return null;
                        }

                        ChangeRequest::whereKey($requests->pluck('id'))->update(['exported_at' => now()]);
                        app(AuditLogger::class)->record('change_request.exported', null, ['jumlah' => $requests->count()]);

                        $rows = [['Nama siswa', 'NISN', 'Data', 'Sebelumnya', 'Menjadi', 'Disetujui']];
                        foreach ($requests as $request) {
                            foreach ($request->payload as $key => $change) {
                                $rows[] = [
                                    $request->student->name, $request->student->nisn,
                                    ChangeRequest::ALLOWED[$key] ?? $key, $change['lama'], $change['baru'],
                                    $request->reviewed_at?->format('Y-m-d'),
                                ];
                            }
                        }

                        // Semua sel lewat SpreadsheetExport (formula injection, 08 C13 / SEC-22).
                        return SpreadsheetExport::download('perubahan-untuk-dapodik-'.now()->format('Ymd').'.xlsx', $rows);
                    }),
            ),
        ];
    }
}
