<?php

namespace App\Filament\Pages;

use App\Academic\Recaps;
use App\Audit\AuditLogger;
use App\Auth\SudoMode;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\User;
use App\Support\SpreadsheetExport;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use UnitEnum;

/** Rekap absensi bulanan per kelas: jumlah H/S/I/A dan persentase kehadiran per siswa + unduh Excel. */
class AttendanceRecap extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Rekap absensi';

    protected static ?string $title = 'Rekap absensi';

    protected static ?string $slug = 'rekap-absensi';

    protected string $view = 'filament.pages.attendance-recap';

    #[Url(as: 'kelas')]
    public ?int $classroomId = null;

    #[Url(as: 'bulan')]
    public ?string $month = null;

    public static function canAccess(): bool
    {
        return (bool) Filament::auth()->user()?->can('ViewAny:Attendance');
    }

    public function mount(): void
    {
        $this->month = $this->normalizedMonth();
        $this->classroomId ??= $this->classroomOptions()->keys()->first();
    }

    /** @return Collection<int, string> */
    public function classroomOptions(): Collection
    {
        return Classroom::inActiveYear()->visibleTo($this->user())->orderBy('grade')->orderBy('name')->pluck('name', 'id');
    }

    /** Kelas terpilih, hanya bila memang boleh diakses user. */
    public function classroom(): ?Classroom
    {
        return $this->classroomId && $this->classroomOptions()->has($this->classroomId)
            ? Classroom::find($this->classroomId)
            : null;
    }

    /** @return Collection<int, array{name: string, nisn: ?string, counts: array<string, int>, total: int, rate: ?float}> */
    public function rows(): Collection
    {
        $classroom = $this->classroom();

        return $classroom ? app(Recaps::class)->attendance($classroom, $this->normalizedMonth())['rows'] : collect();
    }

    public function schoolDays(): int
    {
        $classroom = $this->classroom();

        return $classroom ? app(Recaps::class)->attendance($classroom, $this->normalizedMonth())['days'] : 0;
    }

    protected function getHeaderActions(): array
    {
        return [
            // Daftar nama siswa keluar dari sistem → konfirmasi identitas + audit (docs 06 §3).
            SudoMode::guard(
                Action::make('export')
                    ->label('Unduh Excel')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->disabled(fn () => $this->classroom() === null)
                    ->action(fn () => $this->export()),
            ),
        ];
    }

    protected function export(): mixed
    {
        $classroom = $this->classroom();
        abort_if($classroom === null, 404);

        $month = $this->normalizedMonth();
        $recap = app(Recaps::class)->attendance($classroom, $month);
        $label = Carbon::parse($month.'-01')->translatedFormat('F Y');

        app(AuditLogger::class)->record('attendance.exported', $classroom, ['bulan' => $month]);

        $rows = [
            ["Rekap absensi Kelas {$classroom->name}, {$label}"],
            ["Absensi tercatat pada {$recap['days']} hari sekolah."],
            [],
            ['No.', 'Nama', 'NISN', ...array_values(Attendance::STATUSES), 'Jumlah', 'Kehadiran (%)'],
        ];
        foreach ($recap['rows'] as $i => $row) {
            $rows[] = [$i + 1, $row['name'], $row['nisn'], ...array_values($row['counts']), $row['total'], $row['rate']];
        }

        return SpreadsheetExport::download('rekap-absensi-'.SpreadsheetExport::filenamePart($classroom->name)."-{$month}.xlsx", $rows);
    }

    private function normalizedMonth(): string
    {
        return $this->month && preg_match('/^\d{4}-\d{2}$/', $this->month) ? $this->month : today()->format('Y-m');
    }

    private function user(): User
    {
        /** @var User */
        return Filament::auth()->user();
    }
}
