<?php

namespace Tests\Feature;

use App\Academic\GuardianInvitations;
use App\Filament\Ortu\Pages\ActivateAccount;
use App\Filament\Ortu\Pages\ChildDetail;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Guardian;
use App\Models\Invitation;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Notifications\Auth\EmailOtpCode;
use App\Notifications\Auth\GuardianInvitationMail;
use App\Support\Roles;
use Database\Seeders\DemoAcademicSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/** Undangan, aktivasi, dan portal orang tua (docs 04 §4, 06 §1 & §5, 08 C10). */
class ParentPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        foreach ([Roles::WALI_KELAS => 'wali.kelas', Roles::GURU_MAPEL => 'guru.mapel', Roles::ORTU => 'ortu'] as $role => $local) {
            User::factory()->create(['email' => "{$local}@mapersis.test"])->assignRole($role);
        }
        $this->seed(DemoAcademicSeeder::class);
        $this->parent = User::where('email', 'ortu@mapersis.test')->first();
        Notification::fake();
    }

    private function guardianWithEmail(string $email = 'ibu.baru@contoh.test'): Guardian
    {
        $guardian = Classroom::where('name', '1A')->first()->students->first()->guardians->first();
        $guardian->update(['email' => $email]);

        return $guardian->fresh();
    }

    /** Buat undangan, kirim, dan kembalikan [token, kode]. */
    private function invite(Guardian $guardian): array
    {
        $code = app(GuardianInvitations::class)->create($guardian)['code'];
        app(GuardianInvitations::class)->sendQueued();

        $token = null;
        Notification::assertSentOnDemand(GuardianInvitationMail::class, function (GuardianInvitationMail $mail, array $channels, AnonymousNotifiable $notifiable) use (&$token, $guardian) {
            $token = $mail->token;

            return $notifiable->routes['mail'] === $guardian->email;
        });

        return [$token, $code];
    }

    private function lastOtp(): string
    {
        $otp = null;
        Notification::assertSentOnDemand(EmailOtpCode::class, function (EmailOtpCode $n) use (&$otp) {
            $otp = $n->code;

            return true;
        });

        return $otp;
    }

    public function test_only_guardians_with_email_and_without_account_can_be_invited(): void
    {
        $service = app(GuardianInvitations::class);
        $noEmail = Classroom::where('name', '2A')->first()->students->first()->guardians->first();

        $this->assertNull($service->create($noEmail));
        $this->assertNull($service->create(Guardian::where('user_id', $this->parent->id)->first()));

        $result = $service->create($this->guardianWithEmail());
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{4}-[A-Z2-9]{4}$/', $result['code']);
        $this->assertStringNotContainsString(GuardianInvitations::normalizeCode($result['code']), json_encode(Invitation::first()->getAttributes()));
    }

    public function test_new_invitation_cancels_previous_one(): void
    {
        $guardian = $this->guardianWithEmail();
        [$oldToken] = $this->invite($guardian);
        app(GuardianInvitations::class)->create($guardian);

        Livewire::test(ActivateAccount::class, ['token' => $oldToken])->assertSee('Tautan aktivasi tidak berlaku');
    }

    public function test_sending_respects_the_daily_cap(): void
    {
        Cache::put('invitations:sent:'.today()->toDateString(), GuardianInvitations::DAILY_CAP - 1, now()->endOfDay());
        app(GuardianInvitations::class)->create($this->guardianWithEmail('a@contoh.test'));
        app(GuardianInvitations::class)->create(tap(Classroom::where('name', '3A')->first()->students->first()->guardians->first())->update(['email' => 'b@contoh.test']));

        $this->assertSame(1, app(GuardianInvitations::class)->sendQueued());
        $this->assertSame(1, Invitation::where('status', 'antre')->count(), 'Sisanya menunggu besok.');

        $this->travel(1)->days();
        $this->assertSame(1, app(GuardianInvitations::class)->sendQueued());
    }

    public function test_full_activation_flow_creates_parent_account(): void
    {
        $guardian = $this->guardianWithEmail();
        [$token, $code] = $this->invite($guardian);

        $page = Livewire::test(ActivateAccount::class, ['token' => $token])
            ->set('code', 'SALAH123')->call('checkCode')->assertHasErrors('code')
            ->set('code', strtolower($code))->call('checkCode')->assertHasNoErrors()
            ->assertSet('step', 'otp');

        $page->set('otp', '000000')->call('checkOtp')->assertHasErrors('otp');
        $page->set('otp', $this->lastOtp())->call('checkOtp')->assertSet('step', 'password');
        $page->set('password', 'pendek')->set('password_confirmation', 'pendek')->call('createAccount')->assertHasErrors('password');
        $page->set('password', 'password-ortu-baru')->set('password_confirmation', 'password-ortu-baru')->call('createAccount')
            ->assertSet('step', 'done');

        $user = User::where('email', 'ibu.baru@contoh.test')->first();
        $this->assertTrue($user->hasRole(Roles::ORTU));
        $this->assertSame($user->id, $guardian->fresh()->user_id);
        $this->assertSame('diterima', Invitation::first()->status);
        $this->assertTrue($user->canAccessPanel(Filament::getPanel('ortu')));

        // Tautan tidak bisa dipakai lagi.
        Livewire::test(ActivateAccount::class, ['token' => $token])->assertSee('Tautan aktivasi tidak berlaku');
    }

    public function test_five_wrong_codes_lock_the_invitation(): void
    {
        [$token, $code] = $this->invite($this->guardianWithEmail());

        $page = Livewire::test(ActivateAccount::class, ['token' => $token]);
        foreach (range(1, Invitation::MAX_CODE_ATTEMPTS) as $i) {
            $page->set('code', 'SALAH'.$i)->call('checkCode');
        }

        Livewire::test(ActivateAccount::class, ['token' => $token])->assertSee('Tautan aktivasi tidak berlaku');
    }

    public function test_expired_invitation_cannot_be_used(): void
    {
        [$token] = $this->invite($this->guardianWithEmail());
        $this->travel(Invitation::VALID_DAYS + 1)->days();

        Livewire::test(ActivateAccount::class, ['token' => $token])->assertSee('Tautan aktivasi tidak berlaku');
        $this->get('/ortu/aktivasi/token-asal-asalan')->assertOk()->assertSee('Tautan aktivasi tidak berlaku');
    }

    public function test_existing_staff_account_gets_parent_role_without_new_password(): void
    {
        $teacher = User::where('email', 'wali.kelas@mapersis.test')->first();
        [$token, $code] = $this->invite($this->guardianWithEmail($teacher->email));

        $page = Livewire::test(ActivateAccount::class, ['token' => $token])->set('code', $code)->call('checkCode');
        $page->set('otp', $this->lastOtp())->call('checkOtp')->assertSet('step', 'done')->assertSet('existingAccount', true);

        $this->assertTrue($teacher->fresh()->hasRole(Roles::ORTU));
        $this->assertTrue($teacher->fresh()->hasRole(Roles::WALI_KELAS));
        $this->assertSame(1, User::where('email', $teacher->email)->count());
    }

    public function test_parent_sees_only_own_child_and_only_released_scores(): void
    {
        Filament::setCurrentPanel('ortu');
        $child = Student::visibleToGuardian($this->parent)->first();
        $otherChild = Classroom::where('name', '1A')->first()->students->first();
        $classroom = $child->currentClassroom();
        $semester = Semester::current();
        $subject = Subject::first();

        $released = Assessment::create(['classroom_id' => $classroom->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id, 'title' => 'Ulangan Dirilis', 'max_score' => 100, 'released_at' => now()]);
        $draft = Assessment::create(['classroom_id' => $classroom->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id, 'title' => 'Ulangan Belum Dirilis', 'max_score' => 100]);
        AssessmentScore::create(['assessment_id' => $released->id, 'student_id' => $child->id, 'score' => 88]);
        AssessmentScore::create(['assessment_id' => $draft->id, 'student_id' => $child->id, 'score' => 40]);
        Attendance::create(['student_id' => $child->id, 'classroom_id' => $classroom->id, 'date' => today()->toDateString(), 'status' => 'S', 'note' => 'Demam']);

        $this->actingAs($this->parent)->get('/ortu')->assertOk()->assertSee($child->name)->assertDontSee($otherChild->name);
        $this->actingAs($this->parent)->get("/ortu/anak/{$otherChild->ulid}")->assertNotFound();

        Livewire::actingAs($this->parent)->test(ChildDetail::class, ['student' => $child->ulid])
            ->set('tab', 'nilai')->assertSee('Ulangan Dirilis')->assertSee('88')->assertDontSee('Ulangan Belum Dirilis')
            ->set('tab', 'kehadiran')->assertSee('Demam')
            ->set('tab', 'profil')->assertSee($child->maskedNik())->assertDontSee($child->nik);
    }

    public function test_revoked_guardian_loses_access_to_child(): void
    {
        $child = Student::visibleToGuardian($this->parent)->first();
        $guardian = Guardian::where('user_id', $this->parent->id)->first();
        $child->guardians()->updateExistingPivot($guardian->id, ['can_access_portal' => false, 'revoked_at' => now()]);

        Filament::setCurrentPanel('ortu');
        $this->actingAs($this->parent)->get("/ortu/anak/{$child->ulid}")->assertNotFound();
    }

    public function test_invitation_page_is_for_admins_only(): void
    {
        Filament::setCurrentPanel('admin');
        $admin = User::factory()->create();
        $admin->assignRole(Roles::SUPER_ADMIN);
        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        $this->actingAs($admin)->get('/admin/undangan-ortu')->assertOk()->assertSee('Buat undangan untuk kelas ini');
        $this->actingAs(User::where('email', 'wali.kelas@mapersis.test')->first())->get('/admin/undangan-ortu')->assertForbidden();
    }
}
