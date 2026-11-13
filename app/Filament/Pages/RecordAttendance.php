<?php

namespace App\Filament\Pages;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use BackedEnum;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Absensi harian (docs 03 §2): dibuat untuk HP. Semua siswa default "Hadir"; guru cukup
 * mengetuk yang tidak hadir lalu menyimpan. Hanya wali kelas (kelasnya) atau admin.
 */
class RecordAttendance extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Absensi harian';

    protected static ?string $title = 'Absensi harian';

    protected static ?string $slug = 'absensi';

    protected string $view = 'filament.pages.record-attendance';

    #[Url(as: 'kelas')]
    public ?int $classroomId = null;

    #[Url(as: 'tanggal')]
    public ?string $date = null;

    /** @var array<int, string> student_id => H|S|I|A */
    public array $statuses = [];

    /** @var array<int, string> student_id => keterangan */
    public array $notes = [];

    public bool $alreadySaved = false;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user !== null && ($user->can('Record:Attendance') || $user->can('ManageAll:Attendance'));
    }

    public function mount(): void
    {
        $this->date = $this->date && strtotime($this->date) ? Carbon::parse($this->date)->toDateString() : today()->toDateString();
        $this->classroomId ??= $this->classroomOptions()->keys()->first();
        $this->loadAttendance();
    }

    public function updatedClassroomId(): void
    {
        $this->loadAttendance();
    }

    public function updatedDate(): void
    {
        $this->date = $this->date && strtotime($this->date) ? Carbon::parse($this->date)->toDateString() : today()->toDateString();
        $this->loadAttendance();
    }

    /** @return Collection<int, string> */
    public function classroomOptions(): Collection
    {
        $user = $this->user();

        return Classroom::inActiveYear()
            ->when(! $user->can('ManageAll:Attendance'), fn ($q) => $q->where('homeroom_teacher_id', $user->getKey()))
            ->orderBy('grade')->orderBy('name')
            ->pluck('name', 'id');
    }

    public function classroom(): ?Classroom
    {
        return $this->classroomId && $this->classroomOptions()->has($this->classroomId)
            ? Classroom::find($this->classroomId)
            : null;
    }

    /** @return Collection<int, Student> */
    public function students(): Collection
    {
        return $this->classroom()?->students()->where('status', 'aktif')->get(['students.id', 'students.name', 'students.gender']) ?? collect();
    }

    public function canEdit(): bool
    {
        $classroom = $this->classroom();

        return $classroom !== null && Attendance::canRecord($this->user(), $classroom, Carbon::parse($this->date));
    }

    public function setStatus(int $studentId, string $status): void
    {
        if (! $this->canEdit() || ! isset(Attendance::STATUSES[$status]) || ! $this->students()->contains('id', $studentId)) {
            return;
        }

        $this->statuses[$studentId] = $status;
    }

    public function markAllPresent(): void
    {
        if ($this->canEdit()) {
            $this->statuses = $this->students()->mapWithKeys(fn ($s) => [$s->id => 'H'])->all();
        }
    }

    public function save(): void
    {
        $classroom = $this->classroom();
        $date = Carbon::parse($this->date);

        if (! $classroom || ! Attendance::canRecord($this->user(), $classroom, $date)) {
            Notification::make()->title('Absensi tanggal ini tidak bisa diubah')
                ->body('Guru dapat mengisi atau mengoreksi absensi paling lambat '.Attendance::TEACHER_EDIT_DAYS.' hari ke belakang. Hubungi admin bila perlu koreksi.')
                ->danger()->send();

            return;
        }

        $students = $this->students();

        DB::transaction(function () use ($students, $classroom, $date): void {
            foreach ($students as $student) {
                $status = $this->statuses[$student->id] ?? 'H';
                $note = trim((string) ($this->notes[$student->id] ?? '')) ?: null;

                Attendance::updateOrCreate(
                    ['student_id' => $student->id, 'date' => $date->toDateString()],
                    [
                        'classroom_id' => $classroom->id,
                        'status' => isset(Attendance::STATUSES[$status]) ? $status : 'H',
                        'note' => $note ? mb_substr($note, 0, 200) : null,
                        'recorded_by' => $this->user()->getKey(),
                    ],
                );
            }
        });

        $this->alreadySaved = true;
        $absent = collect($this->statuses)->reject(fn ($s) => $s === 'H')->count();

        Notification::make()
            ->title('Absensi tersimpan')
            ->body($absent === 0 ? 'Semua siswa hadir.' : "{$absent} siswa tidak hadir.")
            ->success()
            ->send();
    }

    private function loadAttendance(): void
    {
        $students = $this->students();
        $existing = Attendance::where('date', $this->date)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        $this->alreadySaved = $existing->isNotEmpty();
        $this->statuses = $students->mapWithKeys(fn ($s) => [$s->id => $existing[$s->id]->status ?? 'H'])->all();
        $this->notes = $students->mapWithKeys(fn ($s) => [$s->id => $existing[$s->id]->note ?? ''])->all();
    }

    private function user(): User
    {
        /** @var User */
        return Filament::auth()->user();
    }
}
