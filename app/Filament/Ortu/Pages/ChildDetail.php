<?php

namespace App\Filament\Ortu\Pages;

use App\Models\Assessment;
use App\Models\Attendance;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

/**
 * Detail anak di portal orang tua (docs 04 §4): Profil, Kehadiran, Nilai.
 * Hanya anak sendiri (Student::visibleTo → 404 untuk anak lain); nilai hanya yang sudah dirilis.
 */
class ChildDetail extends Page
{
    protected static ?string $slug = 'anak/{student}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.ortu.pages.child-detail';

    #[Locked]
    public string $studentUlid = '';

    #[Url]
    public string $tab = 'profil';

    #[Url(as: 'bulan')]
    public ?string $month = null;

    public function mount(string $student): void
    {
        $this->studentUlid = $student;
        $this->student(); // 404 bila bukan anak sendiri
        $this->month = $this->month && preg_match('/^\d{4}-\d{2}$/', $this->month) ? $this->month : today()->format('Y-m');
    }

    public function getTitle(): string
    {
        return $this->student()->name;
    }

    public function student(): Student
    {
        /** @var User $user */
        $user = Filament::auth()->user();

        return Student::visibleToGuardian($user)->where('ulid', $this->studentUlid)->firstOrFail();
    }

    /** @return Collection<int, Attendance> */
    public function absences(): Collection
    {
        $start = Carbon::parse($this->month.'-01');

        return Attendance::where('student_id', $this->student()->id)
            ->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->orderBy('date')
            ->get();
    }

    /** @return Collection<string, Collection<int, array{assessment: Assessment, score: ?float, note: ?string}>> */
    public function scoresBySubject(): Collection
    {
        $student = $this->student();
        $semester = Semester::current();
        $classroom = $student->currentClassroom();

        if (! $semester || ! $classroom) {
            return collect();
        }

        return Assessment::released()
            ->where('classroom_id', $classroom->id)
            ->where('semester_id', $semester->id)
            ->with(['subject', 'scores' => fn ($q) => $q->where('student_id', $student->id)])
            ->orderBy('date')
            ->get()
            ->groupBy(fn (Assessment $a) => $a->subject->name)
            ->map(fn (Collection $items) => $items->map(fn (Assessment $a) => [
                'assessment' => $a,
                'score' => $a->scores->first()?->score,
                'note' => $a->scores->first()?->note,
            ]));
    }
}
