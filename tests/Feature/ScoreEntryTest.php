<?php

namespace Tests\Feature;

use App\Filament\Pages\ScoreEntry;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\DemoAcademicSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Input nilai + rilis ke orang tua (keputusan #6, #8). */
class ScoreEntryTest extends TestCase
{
    use RefreshDatabase;

    private User $homeroom;

    private User $pjokTeacher;

    private Classroom $class4a;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        foreach ([Roles::WALI_KELAS => 'wali.kelas', Roles::GURU_MAPEL => 'guru.mapel', Roles::ORTU => 'ortu'] as $role => $local) {
            User::factory()->create(['email' => "{$local}@mapersis.test"])->assignRole($role);
        }
        $this->seed(DemoAcademicSeeder::class);

        $this->homeroom = User::where('email', 'wali.kelas@mapersis.test')->first();
        $this->pjokTeacher = User::where('email', 'guru.mapel@mapersis.test')->first();
        $this->class4a = Classroom::where('name', '4A')->first();
        Filament::setCurrentPanel('admin');
    }

    private function subject(string $short): Subject
    {
        return Subject::where('short_name', $short)->first();
    }

    public function test_homeroom_teacher_can_score_every_subject_of_own_class_only(): void
    {
        $this->actingAs($this->homeroom);
        $page = Livewire::test(ScoreEntry::class);

        $this->assertSame([$this->class4a->id], $page->instance()->classroomOptions()->keys()->all());
        $this->assertCount(Subject::count(), $page->instance()->subjectOptions());
    }

    public function test_subject_teacher_only_gets_assigned_subject_and_classes(): void
    {
        $this->actingAs($this->pjokTeacher);
        $page = Livewire::test(ScoreEntry::class);

        $this->assertSame(['4A', '5A', '6A'], $page->instance()->classroomOptions()->values()->all());
        $this->assertSame([$this->subject('PJOK')->id], $page->instance()->subjectOptions()->keys()->all());

        // Mencoba mapel lain lewat URL/state → tidak tersedia, tidak bisa membuat penilaian.
        $page->set('subjectId', $this->subject('MTK')->id);
        $this->assertNull($page->instance()->subject());
        $this->assertFalse(Assessment::canManage($this->pjokTeacher, $this->class4a, $this->subject('MTK')));
    }

    public function test_create_assessment_enter_scores_and_release(): void
    {
        $this->actingAs($this->homeroom);
        $students = $this->class4a->students;
        [$first, $second, $third] = [$students[0], $students[1], $students[2]];

        $page = Livewire::test(ScoreEntry::class)
            ->set('subjectId', $this->subject('MTK')->id)
            ->callAction('createAssessment', data: ['title' => 'Sumatif Bab 2 Pecahan', 'type' => 'sumatif', 'date' => today()->toDateString(), 'max_score' => 100])
            ->assertHasNoActionErrors();

        $assessment = Assessment::sole();
        $this->assertSame($assessment->id, $page->get('assessmentId'));

        $page->set("scores.{$first->id}", '87,5')
            ->set("scores.{$second->id}", '120')      // di luar rentang
            ->set("scores.{$third->id}", '70')
            ->set("notes.{$third->id}", 'Perlu latihan soal cerita')
            ->call('save')
            ->assertNotified('Sebagian nilai tidak disimpan');

        $this->assertSame(87.5, AssessmentScore::where('student_id', $first->id)->value('score'));
        $this->assertFalse(AssessmentScore::where('student_id', $second->id)->exists());
        $this->assertSame('Perlu latihan soal cerita', AssessmentScore::where('student_id', $third->id)->value('note'));

        $page->callAction('release');
        $this->assertTrue($assessment->fresh()->isReleased());
    }

    public function test_clearing_a_score_removes_it_and_corrections_are_audited(): void
    {
        $this->actingAs($this->homeroom);
        $student = $this->class4a->students->first();
        $assessment = Assessment::create([
            'classroom_id' => $this->class4a->id, 'subject_id' => $this->subject('MTK')->id,
            'semester_id' => Semester::current()->id, 'title' => 'Formatif 1', 'max_score' => 100,
            'released_at' => now(),
        ]);
        AssessmentScore::create(['assessment_id' => $assessment->id, 'student_id' => $student->id, 'score' => 60]);

        $page = Livewire::test(ScoreEntry::class)->set('subjectId', $this->subject('MTK')->id)->set('assessmentId', $assessment->id);
        $page->set("scores.{$student->id}", '65')->call('save');

        $log = AuditLog::where('action', 'updated')->where('subject_type', (new AssessmentScore)->getMorphClass())->latest('id')->first();
        $this->assertEquals(60, (float) $log->changes['score']['dari']);
        $this->assertEquals(65, (float) $log->changes['score']['menjadi']);

        $page->set("scores.{$student->id}", '')->call('save');
        $this->assertFalse(AssessmentScore::where('student_id', $student->id)->exists());
    }

    public function test_parents_cannot_open_score_entry(): void
    {
        $this->actingAs(User::where('email', 'ortu@mapersis.test')->first())->get('/admin/nilai')->assertRedirect(route('home'));
        $this->actingAs($this->homeroom)->get('/admin/nilai')->assertOk();
    }
}
