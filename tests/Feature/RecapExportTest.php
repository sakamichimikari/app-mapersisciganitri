<?php

namespace Tests\Feature;

use App\Auth\SudoMode;
use App\Filament\Pages\AttendanceRecap;
use App\Filament\Pages\ScoreRecap;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Support\Roles;
use App\Support\SpreadsheetExport;
use Database\Seeders\DemoAcademicSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Rekap & ekspor Excel absensi dan nilai (Fase 5a). */
class RecapExportTest extends TestCase
{
    use RefreshDatabase;

    private User $homeroom;

    private User $pjokTeacher;

    private Classroom $class4a;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        foreach ([Roles::WALI_KELAS => 'wali.kelas', Roles::GURU_MAPEL => 'guru.mapel', Roles::ORTU => 'ortu', Roles::KEPALA_SEKOLAH => 'kepala.sekolah'] as $role => $local) {
            User::factory()->create(['email' => "{$local}@mapersis.test"])->assignRole($role);
        }
        $this->seed(DemoAcademicSeeder::class);

        $this->homeroom = User::where('email', 'wali.kelas@mapersis.test')->first();
        $this->pjokTeacher = User::where('email', 'guru.mapel@mapersis.test')->first();
        $this->class4a = Classroom::where('name', '4A')->first();

        Filament::setCurrentPanel('admin');
    }

    private function assessment(string $shortName, float $score, int $max = 100): Assessment
    {
        $assessment = Assessment::create([
            'classroom_id' => $this->class4a->id,
            'subject_id' => Subject::where('short_name', $shortName)->value('id'),
            'semester_id' => Semester::current()->id,
            'title' => "Ulangan {$shortName}",
            'max_score' => $max,
        ]);
        AssessmentScore::create(['assessment_id' => $assessment->id, 'student_id' => $this->class4a->students->first()->id, 'score' => $score]);

        return $assessment;
    }

    public function test_formula_like_text_is_neutralised(): void
    {
        $this->assertSame("'=HYPERLINK(\"x\")", SpreadsheetExport::safe('=HYPERLINK("x")'));
        $this->assertSame("'+62812", SpreadsheetExport::safe('+62812'));
        $this->assertSame("'@SUM(A1)", SpreadsheetExport::safe('@SUM(A1)'));
        $this->assertSame('Budi', SpreadsheetExport::safe('Budi'));
        $this->assertSame(-5, SpreadsheetExport::safe(-5));
    }

    public function test_attendance_export_needs_identity_confirmation_and_is_audited(): void
    {
        $student = $this->class4a->students->first();
        Attendance::create(['student_id' => $student->id, 'classroom_id' => $this->class4a->id, 'date' => today()->toDateString(), 'status' => 'H']);

        $this->actingAs($this->homeroom);
        Livewire::test(AttendanceRecap::class)->callAction('export')->assertNotified('Konfirmasi identitas dulu');
        $this->assertFalse(AuditLog::where('action', 'attendance.exported')->exists());

        app(SudoMode::class)->confirm($this->homeroom);
        Livewire::test(AttendanceRecap::class)->callAction('export')->assertFileDownloaded('rekap-absensi-4A-'.today()->format('Y-m').'.xlsx');
        $this->assertTrue(AuditLog::where('action', 'attendance.exported')->exists());
    }

    public function test_export_cannot_be_called_directly_to_skip_confirmation(): void
    {
        $this->actingAs($this->homeroom);

        $this->expectException(\Throwable::class);
        Livewire::test(AttendanceRecap::class)->call('export');
    }

    public function test_teacher_cannot_export_another_class(): void
    {
        $other = Classroom::where('name', '1A')->first();
        $this->actingAs($this->homeroom);
        app(SudoMode::class)->confirm($this->homeroom);

        Livewire::test(AttendanceRecap::class)
            ->set('classroomId', $other->id)
            ->assertActionDisabled('export');
        $this->assertFalse(AuditLog::where('action', 'attendance.exported')->exists());
    }

    public function test_score_recap_averages_on_a_0_to_100_scale(): void
    {
        $this->assessment('PJOK', 80);
        $this->assessment('PJOK', 45, 50); // = 90
        $this->assessment('MTK', 70);

        $this->actingAs($this->homeroom);
        $page = Livewire::test(ScoreRecap::class)->instance();
        $row = $page->recap()['rows']->firstWhere('name', $this->class4a->students->first()->name);

        $pjok = Subject::where('short_name', 'PJOK')->value('id');
        $mtk = Subject::where('short_name', 'MTK')->value('id');
        $this->assertSame(85.0, $row['averages'][$pjok]);
        $this->assertSame(70.0, $row['averages'][$mtk]);
        $this->assertSame(77.5, $row['overall']);
    }

    public function test_subject_teacher_only_sees_own_subject(): void
    {
        $this->assessment('PJOK', 80);
        $this->assessment('MTK', 70);

        $this->actingAs($this->pjokTeacher);
        $page = Livewire::test(ScoreRecap::class)->set('classroomId', $this->class4a->id)->instance();

        $this->assertSame(['PJOK'], $page->subjects()->pluck('short_name')->all());
        $row = $page->recap()['rows']->first(fn ($r) => array_filter($r['averages']));
        $this->assertCount(1, $row['averages']);
    }

    public function test_score_export_downloads_after_confirmation(): void
    {
        $this->assessment('PJOK', 80);
        $this->actingAs($this->homeroom);
        app(SudoMode::class)->confirm($this->homeroom);

        Livewire::test(ScoreRecap::class)->callAction('export')->assertFileDownloaded();
        $this->assertTrue(AuditLog::where('action', 'score.exported')->exists());
    }

    public function test_parents_cannot_open_recaps(): void
    {
        $this->actingAs(User::where('email', 'ortu@mapersis.test')->first());

        $this->assertFalse(ScoreRecap::canAccess());
        $this->assertFalse(AttendanceRecap::canAccess());
    }
}
