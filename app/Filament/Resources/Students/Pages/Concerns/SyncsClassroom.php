<?php

namespace App\Filament\Resources\Students\Pages\Concerns;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;

/** Simpan pilihan "Kelas (tahun ajaran berjalan)" dari form ke tabel classroom_student. */
trait SyncsClassroom
{
    protected function syncClassroom(Student $student): void
    {
        $year = AcademicYear::active();
        $classroomId = $this->data['classroom_id'] ?? null;

        if (! $year) {
            return;
        }

        $currentYearIds = Classroom::where('academic_year_id', $year->id)->pluck('id');
        $student->classrooms()->detach($currentYearIds);

        if ($classroomId && $currentYearIds->contains((int) $classroomId)) {
            $student->classrooms()->attach($classroomId);
        }
    }
}
