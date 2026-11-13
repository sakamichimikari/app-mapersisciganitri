<?php

namespace App\Filament\Pages;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\User;
use BackedEnum;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use UnitEnum;

/** Rekap absensi bulanan per kelas: jumlah H/S/I/A dan persentase kehadiran per siswa. */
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

    /** @return Collection<int, array{name: string, counts: array<string, int>, total: int, rate: ?float}> */
    public function rows(): Collection
    {
        if (! $this->classroomId || ! $this->classroomOptions()->has($this->classroomId)) {
            return collect();
        }

        $start = Carbon::parse($this->normalizedMonth().'-01')->startOfMonth();
        $classroom = Classroom::find($this->classroomId);
        $records = Attendance::where('classroom_id', $classroom->id)
            ->whereBetween('date', [$start, $start->copy()->endOfMonth()])
            ->get(['student_id', 'status'])
            ->groupBy('student_id');

        return $classroom->students()->get(['students.id', 'students.name'])->map(function ($student) use ($records) {
            $mine = $records->get($student->id, collect());
            $counts = collect(Attendance::STATUSES)->map(fn ($label, $code) => $mine->where('status', $code)->count())->all();
            $total = array_sum($counts);

            return [
                'name' => $student->name,
                'counts' => $counts,
                'total' => $total,
                'rate' => $total > 0 ? round($counts['H'] / $total * 100, 1) : null,
            ];
        });
    }

    public function schoolDays(): int
    {
        $start = Carbon::parse($this->normalizedMonth().'-01');

        return Attendance::where('classroom_id', $this->classroomId)
            ->whereBetween('date', [$start->copy()->startOfMonth(), $start->copy()->endOfMonth()])
            ->distinct()->count('date');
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
