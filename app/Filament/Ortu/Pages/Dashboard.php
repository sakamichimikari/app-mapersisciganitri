<?php

namespace App\Filament\Ortu\Pages;

use App\Models\Assessment;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Collection;

/** Beranda portal orang tua: kartu setiap anak (docs 04 §4). */
class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Anak saya';

    protected static ?string $navigationLabel = 'Anak saya';

    protected string $view = 'filament.ortu.pages.dashboard';

    /** @return Collection<int, array{student: Student, classroom: ?string, homeroom: ?string, attendance: array<string, int>, released: int}> */
    public function children(): Collection
    {
        /** @var User $user */
        $user = Filament::auth()->user();

        return Student::visibleToGuardian($user)->orderBy('name')->get()->map(function (Student $student) {
            $classroom = $student->currentClassroom();
            $month = Attendance::where('student_id', $student->id)
                ->whereBetween('date', [today()->startOfMonth()->toDateString(), today()->toDateString()])
                ->pluck('status');

            return [
                'student' => $student,
                'classroom' => $classroom?->name,
                'homeroom' => $classroom?->homeroomTeacher?->name,
                'attendance' => collect(Attendance::STATUSES)->map(fn ($l, $code) => $month->filter(fn ($s) => $s === $code)->count())->all(),
                'released' => $classroom ? Assessment::released()->where('classroom_id', $classroom->id)->count() : 0,
            ];
        });
    }
}
