<?php

namespace App\Academic;

use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Perhitungan rekap absensi & nilai (dipakai halaman rekap dan ekspor Excel).
 * Pemanggil WAJIB sudah memastikan kelasnya ada di Classroom::visibleTo($user).
 */
class Recaps
{
    /**
     * @return array{days: int, rows: Collection<int, array{name: string, nisn: ?string, counts: array<string, int>, total: int, rate: ?float}>}
     */
    public function attendance(Classroom $classroom, string $month): array
    {
        $start = Carbon::parse($month.'-01')->startOfMonth();
        $range = [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()];

        $records = Attendance::where('classroom_id', $classroom->id)
            ->whereBetween('date', $range)
            ->get(['student_id', 'status'])
            ->groupBy('student_id');

        $rows = $classroom->students()->get(['students.id', 'students.name', 'students.nisn'])->map(function ($student) use ($records) {
            $mine = $records->get($student->id, collect());
            $counts = collect(Attendance::STATUSES)->map(fn ($label, $code) => $mine->where('status', $code)->count())->all();
            $total = array_sum($counts);

            return [
                'name' => $student->name,
                'nisn' => $student->nisn,
                'counts' => $counts,
                'total' => $total,
                'rate' => $total > 0 ? round($counts['H'] / $total * 100, 1) : null,
            ];
        });

        $days = Attendance::where('classroom_id', $classroom->id)->whereBetween('date', $range)->distinct()->count('date');

        return ['days' => $days, 'rows' => $rows];
    }

    /**
     * Mapel yang boleh dilihat rekapnya oleh $user di kelas ini: semua mapel bila wali kelas,
     * punya ManageAll:Assessment atau ViewAll:Student (kepsek); guru mapel hanya mapel yang diajar.
     *
     * @return Collection<int, Subject>
     */
    public function visibleSubjects(User $user, Classroom $classroom): Collection
    {
        $query = Subject::query()->orderBy('sort')->orderBy('name');

        $all = $user->can('ManageAll:Assessment') || $user->can('ViewAll:Student')
            || $classroom->homeroom_teacher_id === $user->getKey();

        if (! $all) {
            $query->whereIn('id', $classroom->teachingAssignments()->where('user_id', $user->getKey())->pluck('subject_id'));
        }

        return $query->get();
    }

    /**
     * Rata-rata nilai per mapel per siswa pada satu semester, skala 0–100 (nilai dibagi nilai maksimal
     * penilaiannya). Semua penilaian dihitung, sudah atau belum dirilis ke orang tua.
     *
     * @param  Collection<int, Subject>  $subjects
     * @return array{assessments: array<int, int>, rows: Collection<int, array{name: string, nisn: ?string, averages: array<int, ?float>, overall: ?float}>}
     */
    public function scores(Classroom $classroom, Semester $semester, Collection $subjects): array
    {
        $assessments = Assessment::where('classroom_id', $classroom->id)
            ->where('semester_id', $semester->id)
            ->whereIn('subject_id', $subjects->pluck('id'))
            ->get(['id', 'subject_id', 'max_score']);

        $subjectOf = $assessments->pluck('subject_id', 'id');
        $maxOf = $assessments->pluck('max_score', 'id');

        $scores = AssessmentScore::whereIn('assessment_id', $assessments->pluck('id'))
            ->whereNotNull('score')
            ->get(['assessment_id', 'student_id', 'score'])
            ->groupBy('student_id');

        $rows = $classroom->students()->get(['students.id', 'students.name', 'students.nisn'])->map(function ($student) use ($scores, $subjects, $subjectOf, $maxOf) {
            $mine = $scores->get($student->id, collect())->groupBy(fn ($s) => $subjectOf[$s->assessment_id]);

            $averages = $subjects->mapWithKeys(fn (Subject $subject) => [
                $subject->id => $mine->has($subject->id) ? round($mine[$subject->id]->avg(fn ($s) => $s->score / max(1, $maxOf[$s->assessment_id]) * 100), 1) : null,
            ])->all();

            $filled = array_filter($averages, fn ($v) => $v !== null);

            return [
                'name' => $student->name,
                'nisn' => $student->nisn,
                'averages' => $averages,
                'overall' => $filled ? round(array_sum($filled) / count($filled), 1) : null,
            ];
        });

        return [
            'assessments' => $assessments->countBy('subject_id')->all(),
            'rows' => $rows,
        ];
    }
}
