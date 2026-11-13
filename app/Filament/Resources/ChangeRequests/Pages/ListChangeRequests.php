<?php

namespace App\Filament\Resources\ChangeRequests\Pages;

use App\Audit\AuditLogger;
use App\Auth\SudoMode;
use App\Filament\Resources\ChangeRequests\ChangeRequestResource;
use App\Models\ChangeRequest;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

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

                        return response()->streamDownload(function () use ($requests): void {
                            $writer = new Writer;
                            $writer->openToFile('php://output');
                            $writer->addRow(Row::fromValues(['Nama siswa', 'NISN', 'Data', 'Sebelumnya', 'Menjadi', 'Disetujui']));
                            foreach ($requests as $request) {
                                foreach ($request->payload as $key => $change) {
                                    // Cegah formula injection di Excel (08 C13).
                                    $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v;
                                    $writer->addRow(Row::fromValues([
                                        $request->student->name, $request->student->nisn,
                                        ChangeRequest::ALLOWED[$key] ?? $key, $safe($change['lama']), $safe($change['baru']),
                                        $request->reviewed_at?->format('Y-m-d'),
                                    ]));
                                }
                            }
                            $writer->close();
                        }, 'perubahan-untuk-dapodik-'.now()->format('Ymd').'.xlsx');
                    }),
            ),
        ];
    }
}
