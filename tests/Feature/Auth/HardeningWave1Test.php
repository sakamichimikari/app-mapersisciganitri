<?php

namespace Tests\Feature\Auth;

use App\Auth\Mfa\SchoolEmailAuthentication;
use App\Filament\Account\DevicesAndSessions;
use App\Filament\Auth\Login;
use App\Filament\Ortu\Pages\RequestDataChange;
use App\Filament\Resources\Students\Pages\ViewStudent;
use App\Filament\Resources\Students\RelationManagers\GuardiansRelationManager;
use App\Livewire\ContactForm;
use App\Models\ChangeRequest;
use App\Models\Classroom;
use App\Models\ContactMessage;
use App\Models\Slide;
use App\Models\Student;
use App\Models\User;
use App\Support\Roles;
use App\Support\SafeUrl;
use Database\Seeders\DemoAcademicSeeder;
use Database\Seeders\DemoContentSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SchoolProfileSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Filament\Forms\Components\Hidden;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Perbaikan Gelombang 1 hasil audit keamanan 14 Nov 2026 (docs/security-reports/REPORT-2026-11-14.md).
 * Tiap test mengunci satu temuan SEC-xx supaya tidak kembali.
 */
class HardeningWave1Test extends TestCase
{
    use RefreshDatabase;

    // ---- SEC-01: tidak ada akun yang bisa masuk panel mana pun tanpa faktor kedua ------------------------
    // Kedua panel memakai guard dan sesi yang sama. Dulu Super Admin ber-TOTP tidak mendapat OTP email
    // dan panel ortu tidak punya TOTP, jadi /ortu/login selesai hanya dengan password. Keputusan user
    // 14 Nov 2026: Super Admin memakai OTP email saja; OTP email berlaku untuk SEMUA akun.

    /** @return array<string, array{0: list<string>, 1: bool}> */
    public static function accountShapes(): array
    {
        return [
            'super admin' => [[Roles::SUPER_ADMIN], false],
            'super admin dengan secret TOTP lama' => [[Roles::SUPER_ADMIN], true],
            'super admin merangkap ortu' => [[Roles::SUPER_ADMIN, Roles::ORTU], true],
            'wali kelas' => [[Roles::WALI_KELAS], false],
            'guru dengan TOTP' => [[Roles::GURU_MAPEL], true],
            'ortu' => [[Roles::ORTU], false],
            'guru merangkap ortu' => [[Roles::WALI_KELAS, Roles::ORTU], false],
        ];
    }

    /** @param list<string> $roles */
    #[DataProvider('accountShapes')]
    public function test_every_account_has_a_second_factor_on_both_panels(array $roles, bool $hasTotpSecret): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->assignRole(...$roles);

        if ($hasTotpSecret) {
            $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        }

        $user = $user->fresh();

        foreach (['admin', 'ortu'] as $panel) {
            $enabled = collect(Filament::getPanel($panel)->getMultiFactorAuthenticationProviders())
                ->filter(fn ($provider) => $provider->isEnabled($user));

            $this->assertNotEmpty($enabled, "Panel {$panel}: akun ini harus ditantang minimal satu faktor kedua.");
            $this->assertTrue(
                $enabled->contains(fn ($provider) => $provider instanceof SchoolEmailAuthentication),
                "Panel {$panel}: OTP email harus selalu aktif.",
            );
        }
    }

    public function test_totp_is_not_offered_to_super_admin_but_stays_available_to_teachers(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole(Roles::SUPER_ADMIN);
        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $teacher = User::factory()->create();
        $teacher->assignRole(Roles::GURU_MAPEL);
        $teacher->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        $totp = collect(Filament::getPanel('admin')->getMultiFactorAuthenticationProviders())
            ->first(fn ($provider) => $provider instanceof AppAuthentication);

        $this->assertFalse($totp->isEnabled($admin->fresh()), 'Super Admin tidak memakai authenticator.');
        $this->assertTrue($totp->isEnabled($teacher->fresh()), 'Guru yang memilih TOTP tetap bisa memakainya.');
    }

    // ---- SEC-02: URL tombol slide tidak boleh berskema berbahaya -----------------------------------------

    /** @return array<string, array{0: string, 1: bool}> */
    public static function ctaUrls(): array
    {
        return [
            'path internal' => ['/spmb', true],
            'https penuh' => ['https://ppdb.bandung.go.id/info', true],
            'javascript' => ['javascript:alert(1)', false],
            'javascript huruf besar' => ['JaVaScRiPt:alert(1)', false],
            'javascript spasi depan' => [' javascript:alert(1)', false],
            'data uri' => ['data:text/html;base64,PHNjcmlwdD4=', false],
            'protocol relative' => ['//evil.example', false],
            'backslash' => ['/\\evil.example', false],
            'http polos' => ['http://evil.example', false],
            'vbscript' => ['vbscript:msgbox(1)', false],
            'kontrol karakter' => ["/spmb\nSet-Cookie: x=1", false],
        ];
    }

    #[DataProvider('ctaUrls')]
    public function test_safe_url_validation(string $url, bool $safe): void
    {
        $this->assertSame($safe, SafeUrl::isSafe($url), $url);
    }

    public function test_slide_never_stores_a_dangerous_cta_url(): void
    {
        $slide = Slide::create(['image' => 'x.jpg', 'cta_label' => 'Klik', 'cta_url' => 'javascript:alert(1)']);
        $this->assertNull($slide->fresh()->cta_url);

        $ok = Slide::create(['image' => 'y.jpg', 'cta_label' => 'Info', 'cta_url' => '/spmb']);
        $this->assertSame('/spmb', $ok->fresh()->cta_url);
    }

    public function test_homepage_does_not_render_a_legacy_dangerous_cta(): void
    {
        $this->seed(SchoolProfileSeeder::class);
        $slide = Slide::create(['image' => 'x.jpg', 'cta_label' => 'Tombol Bahaya', 'is_active' => true]);
        // Simulasi baris lama yang tersimpan sebelum perbaikan (lewati mutator model).
        \DB::table('slides')->where('id', $slide->id)->update(['cta_url' => 'javascript:alert(1)']);

        $this->get('/')->assertOk()->assertDontSee('javascript:alert(1)', false);
    }

    // ---- SEC-03: Cloudflare dipercaya tanpa bergantung pada env() ---------------------------------------

    public function test_client_ip_is_read_from_forwarded_for_only_when_request_comes_from_cloudflare(): void
    {
        Route::get('/_test/ip', fn () => response()->json([
            'ip' => request()->ip(),
            'host' => request()->getHost(),
        ]))->middleware('web');

        // Dari edge Cloudflare: percayai X-Forwarded-For.
        $this->withServerVariables(['REMOTE_ADDR' => '173.245.48.10'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.7'])
            ->getJson('/_test/ip')
            ->assertJsonPath('ip', '203.0.113.7');

        // Dari IP lain: header palsu diabaikan.
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.9'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.7'])
            ->getJson('/_test/ip')
            ->assertJsonPath('ip', '198.51.100.9');
    }

    public function test_forwarded_host_header_is_not_trusted(): void
    {
        Route::get('/_test/host', fn () => response()->json(['host' => request()->getHost()]))->middleware('web');

        $this->withServerVariables(['REMOTE_ADDR' => '173.245.48.10'])
            ->withHeaders(['X-Forwarded-Host' => 'evil.example', 'X-Forwarded-For' => '203.0.113.7'])
            ->getJson('/_test/host')
            ->assertJsonMissing(['host' => 'evil.example']);
    }

    // ---- SEC-04: "Ingat saya" bawaan Laravel dimatikan ---------------------------------------------------

    public function test_login_remember_checkbox_is_replaced_by_non_dehydrated_hidden_field(): void
    {
        $component = (new ReflectionMethod(Login::class, 'getRememberFormComponent'))->invoke(new Login);

        $this->assertInstanceOf(Hidden::class, $component);
        $this->assertFalse($component->isDehydrated(), 'Nilai remember dari klien tidak boleh pernah sampai ke guard.');
    }

    // ---- SEC-05: keluarkan semua sesi juga memutus cookie recaller ---------------------------------------

    public function test_sign_out_everywhere_rotates_remember_token(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['remember_token' => 'token-lama']);
        $user->assignRole(Roles::WALI_KELAS);

        Filament::setCurrentPanel('admin');
        Livewire::actingAs($user)->test(DevicesAndSessions::class)
            ->callAction('signOutEverywhereElse');

        $this->assertNotSame('token-lama', $user->fresh()->remember_token);
    }

    // ---- SEC-07: hanya pemegang izin khusus yang boleh mencabut akses portal -----------------------------

    public function test_subject_teacher_cannot_revoke_guardian_portal_access(): void
    {
        $this->seed(RoleSeeder::class);
        $teacher = User::factory()->create(['email' => 'guru.mapel@mapersis.test']);
        $teacher->assignRole(Roles::GURU_MAPEL);
        $this->seed(DemoAcademicSeeder::class);

        $student = Classroom::where('name', '4A')->first()->students->first();
        $guardian = $student->guardians->first();

        Filament::setCurrentPanel('admin');
        Livewire::actingAs($teacher)
            ->test(GuardiansRelationManager::class, ['ownerRecord' => $student, 'pageClass' => ViewStudent::class])
            ->assertTableActionHidden('revokePortal', $guardian);
    }

    public function test_super_admin_can_see_revoke_portal_action(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole(Roles::SUPER_ADMIN);
        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->seed(DemoAcademicSeeder::class);

        $student = Classroom::where('name', '4A')->first()->students->first();
        $guardian = $student->guardians->first();

        Filament::setCurrentPanel('admin');
        Livewire::actingAs($admin)
            ->test(GuardiansRelationManager::class, ['ownerRecord' => $student, 'pageClass' => ViewStudent::class])
            ->assertTableActionVisible('revokePortal', $guardian);
    }

    // ---- SEC-09: header keamanan juga di panel Filament ---------------------------------------------------

    #[DataProvider('panelLoginUrls')]
    public function test_panel_pages_send_security_headers(string $url): void
    {
        $this->get($url)
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    /** @return array<string, array{0: string}> */
    public static function panelLoginUrls(): array
    {
        return ['admin login' => ['/admin/login'], 'ortu login' => ['/ortu/login']];
    }

    // ---- SEC-15: payload pengajuan tidak bisa dibaca lewat method publik Livewire -------------------------

    public function test_change_request_history_is_not_callable_from_the_browser(): void
    {
        $this->seed(RoleSeeder::class);
        User::factory()->create(['email' => 'ortu@mapersis.test'])->assignRole(Roles::ORTU);
        $this->seed(DemoAcademicSeeder::class);
        $parent = User::where('email', 'ortu@mapersis.test')->first();
        $child = Student::visibleToGuardian($parent)->first();

        Filament::setCurrentPanel('ortu');

        foreach (['history', 'student', 'guardian'] as $method) {
            // Komponen baru per method: setelah respons 403 snapshot komponen lama tidak bisa dipakai lagi.
            $component = Livewire::actingAs($parent)->test(RequestDataChange::class, ['student' => $child->ulid]);

            // Filament menolak method #[Unexposed] dengan 403 lewat hook `call` Livewire; Livewire::test
            // bisa melempar HttpException atau mencatatnya sebagai status respons.
            try {
                $component->call($method)->assertStatus(403);
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode(), "Method {$method}()");
            }
        }
    }

    public function test_change_request_hides_decrypted_payload_when_serialised(): void
    {
        $request = new ChangeRequest;
        $request->setRawAttributes(['payload' => 'x', 'attachment' => 'y', 'status' => 'menunggu']);

        $this->assertArrayNotHasKey('payload', $request->toArray());
        $this->assertArrayNotHasKey('attachment', $request->toArray());
    }

    // ---- SEC-25: Turnstile fail-closed di produksi + percobaan gagal dibatasi -----------------------------

    public function test_contact_form_fails_closed_in_production_without_turnstile_secret(): void
    {
        $this->app['env'] = 'production';
        config(['services.turnstile.secret' => null]);

        $component = Livewire::test(ContactForm::class);
        $this->travel(5)->seconds();
        $component->set('name', 'Ibu Sari')->set('contact', 'sari@contoh.test')
            ->set('message', 'Pesan yang cukup panjang untuk lolos validasi.')
            ->call('send')->assertHasErrors('message');

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_failed_turnstile_attempts_are_limited(): void
    {
        config(['services.turnstile.secret' => 'secret-uji']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);

        $component = Livewire::test(ContactForm::class);
        $this->travel(5)->seconds();
        $component->set('name', 'Bot')->set('contact', 'bot@contoh.test')
            ->set('message', 'Pesan yang cukup panjang untuk lolos validasi.')
            ->set('turnstileToken', 'palsu');

        for ($i = 0; $i < ContactForm::MAX_FAILED_VERIFICATIONS; $i++) {
            $component->call('send');
        }

        Http::assertSentCount(ContactForm::MAX_FAILED_VERIFICATIONS);

        // Percobaan berikutnya ditolak tanpa memanggil Cloudflare lagi.
        $component->call('send')->assertHasErrors('message');
        Http::assertSentCount(ContactForm::MAX_FAILED_VERIFICATIONS);
    }

    // ---- SEC-26: retensi pesan kontak benar-benar dijadwalkan ---------------------------------------------

    public function test_contact_messages_are_scheduled_for_pruning_after_one_year(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains((string) $e->command, 'model:prune'));

        $this->assertNotNull($event);
        $this->assertStringContainsString('ContactMessage', (string) $event->command);

        $old = ContactMessage::create(['name' => 'Lama', 'contact' => 'a@b.test', 'message' => 'x', 'status' => 'baru']);
        $old->forceFill(['created_at' => now()->subYear()->subDay()])->saveQuietly();
        $recent = ContactMessage::create(['name' => 'Baru', 'contact' => 'a@b.test', 'message' => 'x', 'status' => 'baru']);

        $this->artisan('model:prune', ['--model' => [ContactMessage::class]])->assertSuccessful();

        $this->assertNull(ContactMessage::find($old->id));
        $this->assertNotNull(ContactMessage::find($recent->id));
    }

    // ---- SEC-39: seeder demo menolak jalan di produksi ----------------------------------------------------

    public function test_demo_seeders_refuse_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        foreach ([DemoAcademicSeeder::class, DemoContentSeeder::class] as $seeder) {
            $threw = false;
            try {
                (new $seeder)->run();
            } catch (HttpException $e) {
                $threw = $e->getStatusCode() === 403;
            }
            $this->assertTrue($threw, "{$seeder} harus menolak jalan di produksi.");
        }
    }

    // ---- SEC-08 / SEC-37: guard produksi ------------------------------------------------------------------

    public function test_backup_run_is_refused_in_production_without_archive_password(): void
    {
        $this->app['env'] = 'production';
        config(['backup.backup.password' => null]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('BACKUP_ARCHIVE_PASSWORD');

        event(new CommandStarting(
            'backup:run',
            new ArrayInput([]),
            new NullOutput,
        ));
    }
}
