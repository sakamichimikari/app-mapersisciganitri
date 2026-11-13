<?php

namespace App\Filament\Pages;

use App\Academic\Recaps;
use App\Audit\AuditLogger;
use App\Auth\SudoMode;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Support\SpreadsheetExport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Rekap nilai per kelas per semester: rata-rata tiap mapel (skala 0–100) + unduh Excel.
 * Wali kelas & kepsek: semua mapel; guru mapel: hanya mapel yang diajar di kelas itu.
 */
class ScoreRecap extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Rekap nilai';

    protected static ?string $title = 'Rekap nilai';

    protected static ?string $slug = 'rekap-nilai';

    protected string $view = 'filament.pages.score-recap';

    #[Url(as: 'kelas')]
    public ?int $classroomId = null;

    #[Url(as: 'semester')]
    public ?int $semesterId = null;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user !== null && ($user->can('Manage:Assessment') || $user->can('ManageAll:Assessment') || $user->can('ViewAll:Student'));
    }

    public function mount(): void
    {
        $this->classroomId ??= $this->classroomOptions()->keys()->first();
        $this->semesterId ??= Semester::current()?->id ?? $this->semesterOptions()->keys()->first();
    }

    /** @return Collection<int, string> */
    public function classroomOptions(): Collection
    {
        return Classroom::inActiveYear()->visibleTo($this->user())->orderBy('grade')->orderBy('name')->pluck('name', 'id');
    }

    /** @return Collection<int, string> */
    public function semesterOptions(): Collection
    {
        $classroom = $this->classroom();

        return $classroom
            ? Semester::where('academic_year_id', $classroom->academic_year_id)->orderBy('number')->get()->mapWithKeys(fn (Semester $s) => [$s->id => $s->label])
            : collect();
    }

    public function classroom(): ?Classroom
    {
        return $this->classroomId && $this->classroomOptions()->has($this->classroomId)
            ? Classroom::find($this->classroomId)
            : null;
    }

    public function semester(): ?Semester
    {
        return $this->semesterId && $this->semesterOptions()->has($this->semesterId)
            ? Semester::find($this->semesterId)
            : null;
    }

    /** @return Collection<int, Subject> */
    public function subjects(): Collection
    {
        $classroom = $this->classroom();

        return $classroom ? app(Recaps::class)->visibleSubjects($this->user(), $classroom) : collect();
    }

    /** @return array{assessments: array<int, int>, rows: Collection<int, array<string, mixed>>} */
    public function recap(): array
    {
        $classroom = $this->classroom();
        $semester = $this->semester();

        if (! $classroom || ! $semester) {
            return ['assessments' => [], 'rows' => collect()];
        }

        return app(Recaps::class)->scores($classroom, $semester, $this->subjects());
    }

    public function updatedClassroomId(): void
    {
        if (! $this->semesterOptions()->has($this->semesterId)) {
            $this->semesterId = $this->semesterOptions()->keys()->first();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            SudoMode::guard(
                Action::make('export')
                    ->label('Unduh Excel')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->disabled(fn () => $this->classroom() === null || $this->semester() === null)
                    ->action(fn () => $this->export()),
            ),
        ];
    }

    protected function export(): mixed
    {
        $classroom = $this->classroom();
        $semester = $this->semester();
        abort_if(! $classroom || ! $semester, 404);

        $subjects = $this->subjects();
        $recap = app(Recaps::class)->scores($classroom, $semester, $subjects);

        app(AuditLogger::class)->record('score.exported', $classroom, ['semester' => $semester->label]);

        $rows = [
            ["Rekap nilai Kelas {$classroom->name}, {$semester->label}"],
            ['Rata-rata semua penilaian pada semester ini, skala 0–100. Termasuk nilai yang belum dirilis ke orang tua.'],
            [],
            ['No.', 'Nama', 'NISN', ...$subjects->map(fn (Subject $s) => $s->short_name ?: $s->name)->all(), 'Rata-rata'],
        ];
        foreach ($recap['rows'] as $i => $row) {
            $rows[] = [$i + 1, $row['name'], $row['nisn'], ...array_values($row['averages']), $row['overall']];
        }

        $slug = str($semester->label)->slug();

        return SpreadsheetExport::download('rekap-nilai-'.SpreadsheetExport::filenamePart($classroom->name)."-{$slug}.xlsx", $rows);
    }

    private function user(): User
    {
        /** @var User */
        return Filament::auth()->user();
    }
}
