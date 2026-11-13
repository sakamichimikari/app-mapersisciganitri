<?php

namespace App\Filament\Pages;

use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Input nilai (keputusan #6 & #8): pilih kelas + mapel → buat penilaian → isi nilai →
 * "Rilis ke orang tua". Wali kelas: semua mapel kelasnya; guru mapel: mapel yang diajar.
 */
class ScoreEntry extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Input nilai';

    protected static ?string $title = 'Input nilai';

    protected static ?string $slug = 'nilai';

    protected string $view = 'filament.pages.score-entry';

    #[Url(as: 'kelas')]
    public ?int $classroomId = null;

    #[Url(as: 'mapel')]
    public ?int $subjectId = null;

    #[Url(as: 'penilaian')]
    public ?int $assessmentId = null;

    /** @var array<int, string|null> student_id => nilai (teks dari input) */
    public array $scores = [];

    /** @var array<int, string|null> */
    public array $notes = [];

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user !== null && ($user->can('Manage:Assessment') || $user->can('ManageAll:Assessment'));
    }

    public function mount(): void
    {
        $this->classroomId ??= $this->classroomOptions()->keys()->first();
        $this->subjectId ??= $this->subjectOptions()->keys()->first();
        $this->loadScores();
    }

    public function updatedClassroomId(): void
    {
        $this->subjectId = $this->subjectOptions()->keys()->first();
        $this->assessmentId = null;
        $this->loadScores();
    }

    public function updatedSubjectId(): void
    {
        $this->assessmentId = null;
        $this->loadScores();
    }

    public function updatedAssessmentId(): void
    {
        $this->loadScores();
    }

    /** @return Collection<int, string> */
    public function classroomOptions(): Collection
    {
        $user = $this->user();

        return Classroom::inActiveYear()
            ->when(! $user->can('ManageAll:Assessment'), fn ($q) => $q->where(fn ($w) => $w
                ->where('homeroom_teacher_id', $user->getKey())
                ->orWhereHas('teachingAssignments', fn ($t) => $t->where('user_id', $user->getKey()))))
            ->orderBy('grade')->orderBy('name')
            ->pluck('name', 'id');
    }

    /** @return Collection<int, string> */
    public function subjectOptions(): Collection
    {
        $classroom = $this->classroom();

        if (! $classroom) {
            return collect();
        }

        return Subject::orderBy('sort')->get()
            ->filter(fn (Subject $subject) => Assessment::canManage($this->user(), $classroom, $subject))
            ->pluck('name', 'id');
    }

    public function classroom(): ?Classroom
    {
        return $this->classroomId && $this->classroomOptions()->has($this->classroomId) ? Classroom::find($this->classroomId) : null;
    }

    public function subject(): ?Subject
    {
        return $this->subjectId && $this->subjectOptions()->has($this->subjectId) ? Subject::find($this->subjectId) : null;
    }

    /** @return Collection<int, Assessment> */
    public function assessments(): Collection
    {
        $classroom = $this->classroom();
        $subject = $this->subject();
        $semester = Semester::current();

        if (! $classroom || ! $subject || ! $semester) {
            return collect();
        }

        return Assessment::where('classroom_id', $classroom->id)
            ->where('subject_id', $subject->id)
            ->where('semester_id', $semester->id)
            ->latest('date')->latest('id')
            ->get();
    }

    public function assessment(): ?Assessment
    {
        return $this->assessmentId ? $this->assessments()->firstWhere('id', $this->assessmentId) : null;
    }

    /** @return Collection<int, Student> */
    public function students(): Collection
    {
        return $this->classroom()?->students()->where('status', 'aktif')->get(['students.id', 'students.name']) ?? collect();
    }

    public function createAssessmentAction(): Action
    {
        return Action::make('createAssessment')
            ->label('Buat penilaian')
            ->icon(Heroicon::OutlinedPlus)
            ->visible(fn (): bool => $this->classroom() && $this->subject() && Semester::current())
            ->schema([
                TextInput::make('title')->label('Nama penilaian')->required()->maxLength(120)
                    ->placeholder('Contoh: Sumatif Bab 2 Pecahan'),
                Select::make('type')->label('Jenis')->options(Assessment::TYPES)->native(false),
                DatePicker::make('date')->label('Tanggal')->default(today())->native(false)->displayFormat('j M Y'),
                TextInput::make('max_score')->label('Nilai maksimal')->numeric()->default(100)->minValue(1)->maxValue(1000)->required(),
            ])
            ->action(function (array $data): void {
                abort_unless(Assessment::canManage($this->user(), $this->classroom(), $this->subject()), 403);

                $assessment = Assessment::create([
                    ...$data,
                    'classroom_id' => $this->classroom()->id,
                    'subject_id' => $this->subject()->id,
                    'semester_id' => Semester::current()->id,
                    'created_by' => $this->user()->getKey(),
                ]);

                $this->assessmentId = $assessment->id;
                $this->loadScores();
            });
    }

    public function releaseAction(): Action
    {
        return Action::make('release')
            ->label('Rilis ke orang tua')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->requiresConfirmation()
            ->modalHeading('Rilis nilai ke orang tua?')
            ->modalDescription('Setelah dirilis, nilai ini terlihat di portal orang tua. Nilai masih bisa dikoreksi, dan setiap perubahan tercatat.')
            ->modalSubmitActionLabel('Ya, rilis')
            ->visible(fn (): bool => $this->assessment() && ! $this->assessment()->isReleased())
            ->action(function (): void {
                $this->save(notify: false);
                $assessment = $this->assessment();
                abort_unless($assessment && Assessment::canManage($this->user(), $this->classroom(), $this->subject()), 403);
                $assessment->update(['released_at' => now()]);
                Notification::make()->title('Nilai sudah dirilis ke orang tua')->success()->send();
            });
    }

    public function save(bool $notify = true): void
    {
        $assessment = $this->assessment();

        if (! $assessment || ! Assessment::canManage($this->user(), $this->classroom(), $this->subject())) {
            Notification::make()->title('Nilai tidak bisa disimpan')->danger()->send();

            return;
        }

        $invalid = [];

        DB::transaction(function () use ($assessment, &$invalid): void {
            foreach ($this->students() as $student) {
                $raw = trim(str_replace(',', '.', (string) ($this->scores[$student->id] ?? '')));
                $note = trim((string) ($this->notes[$student->id] ?? '')) ?: null;

                if ($raw !== '' && (! is_numeric($raw) || (float) $raw < 0 || (float) $raw > $assessment->max_score)) {
                    $invalid[] = $student->name;

                    continue;
                }

                $value = $raw === '' ? null : round((float) $raw, 2);
                $existing = AssessmentScore::where('assessment_id', $assessment->id)->where('student_id', $student->id)->first();

                if ($value === null && $note === null) {
                    $existing?->delete();

                    continue;
                }

                AssessmentScore::updateOrCreate(
                    ['assessment_id' => $assessment->id, 'student_id' => $student->id],
                    ['score' => $value, 'note' => $note ? mb_substr($note, 0, 200) : null],
                );
            }
        });

        if ($invalid !== []) {
            Notification::make()
                ->title('Sebagian nilai tidak disimpan')
                ->body('Nilai harus angka 0–'.$assessment->max_score.'. Periksa: '.implode(', ', array_slice($invalid, 0, 5)).(count($invalid) > 5 ? ', …' : ''))
                ->warning()->persistent()->send();
        } elseif ($notify) {
            Notification::make()->title('Nilai tersimpan')->success()->send();
        }

        $this->loadScores();
    }

    private function loadScores(): void
    {
        $assessment = $this->assessment();

        if (! $assessment) {
            $this->assessmentId = $this->assessments()->first()?->id;
            $assessment = $this->assessment();
        }

        $existing = $assessment ? $assessment->scores()->get()->keyBy('student_id') : collect();
        $format = fn (?float $v) => $v === null ? null : rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');

        $this->scores = $this->students()->mapWithKeys(fn ($s) => [$s->id => $format($existing[$s->id]->score ?? null)])->all();
        $this->notes = $this->students()->mapWithKeys(fn ($s) => [$s->id => $existing[$s->id]->note ?? null])->all();
    }

    private function user(): User
    {
        /** @var User */
        return Filament::auth()->user();
    }
}
