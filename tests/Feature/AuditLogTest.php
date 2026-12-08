<?php

namespace Tests\Feature;

use App\Audit\Auditable;
use App\Audit\AuditLogger;
use App\Filament\Auth\Login;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\Auth\NewDeviceLogin;
use App\Support\Roles;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Audit log (docs 06 §6, 08 C1) + email login dari perangkat baru. */
class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        Notification::fake();
        Filament::setCurrentPanel('admin');
    }

    public function test_model_changes_are_recorded_without_passwords(): void
    {
        $user = User::factory()->create(['name' => 'Bu Rina']);
        $user->update(['name' => 'Bu Rina Lestari', 'password' => 'password-baru-panjang']);

        $log = AuditLog::where('action', 'updated')->where('subject_id', $user->id)->where('subject_type', $user->getMorphClass())->sole();

        $this->assertSame(['dari' => 'Bu Rina', 'menjadi' => 'Bu Rina Lestari'], $log->changes['name']);
        $this->assertArrayNotHasKey('password', $log->changes);

        $created = AuditLog::where('action', 'created')->where('subject_id', $user->id)->where('subject_type', $user->getMorphClass())->sole();
        $this->assertArrayNotHasKey('password', $created->changes);
        $this->assertArrayNotHasKey('remember_token', $created->changes);
    }

    public function test_sensitive_fields_are_recorded_by_name_only(): void
    {
        Schema::create('contoh_siswa', function ($table) {
            $table->id();
            $table->string('nama');
            $table->string('nik');
            $table->timestamps();
        });

        $model = new class extends Model
        {
            use Auditable;

            protected $table = 'contoh_siswa';

            protected $guarded = [];

            protected array $auditSensitive = ['nik'];
        };

        $siswa = $model->newQuery()->create(['nama' => 'Ani', 'nik' => '3273010101010001']);
        $siswa->update(['nik' => '3273010101010002']);

        $json = json_encode(AuditLog::all()->pluck('changes'));
        $this->assertStringNotContainsString('3273010101010001', $json);
        $this->assertStringNotContainsString('3273010101010002', $json);
        $this->assertSame(AuditLogger::HIDDEN_VALUE, AuditLog::where('action', 'updated')->sole()->changes['nik']);
    }

    public function test_audit_log_cannot_be_edited_or_deleted(): void
    {
        $log = app(AuditLogger::class)->record('auth.login');

        $this->expectException(LogicException::class);
        $log->update(['action' => 'dipalsukan']);
    }

    public function test_audit_log_cannot_be_deleted(): void
    {
        $log = app(AuditLogger::class)->record('auth.login');

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_old_entries_are_pruned_after_two_years(): void
    {
        app(AuditLogger::class)->record('auth.login');
        $this->travel(AuditLog::RETENTION_YEARS)->years();
        $this->travel(1)->days();
        app(AuditLogger::class)->record('auth.logout');

        $this->artisan('model:prune', ['--model' => [AuditLog::class]]);

        $this->assertSame(['auth.logout'], AuditLog::pluck('action')->all());
    }

    public function test_role_changes_and_failed_logins_are_recorded(): void
    {
        $user = User::factory()->create(['email' => 'guru@mapersis.test']);
        $user->assignRole(Roles::WALI_KELAS);
        $user->removeRole(Roles::WALI_KELAS);
        Role::create(['name' => 'piket', 'guard_name' => 'web']);

        Livewire::test(Login::class)
            ->set('data.email', 'guru@mapersis.test')
            ->set('data.password', 'salah')
            ->call('authenticate');

        $this->assertSame(['wali_kelas'], AuditLog::where('action', 'role.attached')->sole()->changes['role']);
        $this->assertSame(['wali_kelas'], AuditLog::where('action', 'role.detached')->sole()->changes['role']);
        $this->assertTrue(AuditLog::where('action', 'created')->where('subject_type', (new Role)->getMorphClass())->exists());

        $failed = AuditLog::where('action', 'auth.login_failed')->sole();
        $this->assertSame($user->id, $failed->subject_id);
        $this->assertStringNotContainsString('salah', json_encode($failed->toArray()), 'Password yang dicoba tidak boleh tercatat.');
    }

    public function test_login_from_new_device_emails_the_user_but_not_on_first_ever_login(): void
    {
        $user = User::factory()->create();

        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0) Chrome/130.0');
        Auth::login($user);
        Notification::assertNotSentTo($user, NewDeviceLogin::class);
        Auth::logout();

        Auth::login($user); // perangkat sama
        Notification::assertNotSentTo($user, NewDeviceLogin::class);
        Auth::logout();

        $this->app['request']->headers->set('User-Agent', 'Mozilla/5.0 (Linux; Android 14) Chrome/130.0 Mobile');
        Auth::login($user); // perangkat baru

        Notification::assertSentTo($user, NewDeviceLogin::class, fn (NewDeviceLogin $n) => $n->device === 'Chrome di Android');
    }

    public function test_only_permitted_roles_can_open_activity_history(): void
    {
        $kepsek = User::factory()->create();
        $kepsek->assignRole(Roles::KEPALA_SEKOLAH);
        $guru = User::factory()->create();
        $guru->assignRole(Roles::WALI_KELAS);

        $this->actingAs($kepsek)->get('/admin/riwayat-aktivitas')->assertOk()->assertSee('Riwayat aktivitas');
        $this->actingAs($guru)->get('/admin/riwayat-aktivitas')->assertForbidden();
    }
}
