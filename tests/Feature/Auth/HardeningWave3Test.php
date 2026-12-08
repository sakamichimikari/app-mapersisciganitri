<?php

namespace Tests\Feature\Auth;

use App\Academic\ChangeRequests;
use App\Auth\LoginLockout;
use App\Filament\Account\EditProfile;
use App\Filament\Ortu\Pages\RequestDataChange;
use App\Filament\Resources\Albums\Pages\CreateAlbum;
use App\Filament\Resources\ChangeRequests\ChangeRequestResource;
use App\Filament\Support\InitialsAvatarProvider;
use App\Http\Middleware\EnforceSessionTimeouts;
use App\Models\Album;
use App\Models\AuditLog;
use App\Models\ChangeRequest;
use App\Models\Guardian;
use App\Models\Invitation;
use App\Models\Student;
use App\Models\User;
use App\Support\ImageSanitizer;
use App\Support\PrivateFileSweeper;
use App\Support\ProductionPreflight;
use App\Support\Roles;
use App\Support\SensitiveData;
use Database\Seeders\DemoAcademicSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

/**
 * Perbaikan Gelombang 3 hasil audit keamanan 14 Nov 2026 (docs/security-reports/REPORT-2026-11-14.md).
 * Tiap test mengunci satu temuan SEC-xx supaya tidak kembali.
 */
class HardeningWave3Test extends TestCase
{
    use RefreshDatabase;

    private User $parent;

    private User $homeroom;

    private User $subjectTeacher;

    private User $admin;

    private Student $child;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        foreach ([Roles::WALI_KELAS => 'wali.kelas', Roles::GURU_MAPEL => 'guru.mapel', Roles::ORTU => 'ortu'] as $role => $local) {
            User::factory()->create(['email' => "{$local}@mapersis.test"])->assignRole($role);
        }
        $this->seed(DemoAcademicSeeder::class);

        $this->parent = User::where('email', 'ortu@mapersis.test')->first();
        $this->homeroom = User::where('email', 'wali.kelas@mapersis.test')->first();
        $this->subjectTeacher = User::where('email', 'guru.mapel@mapersis.test')->first();
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Roles::SUPER_ADMIN);
        $this->child = Student::visibleToGuardian($this->parent)->first();
    }

    private function request(array $attributes = []): ChangeRequest
    {
        return ChangeRequest::create([
            'student_id' => $this->child->id,
            'guardian_id' => Guardian::where('user_id', $this->parent->id)->first()->id,
            'requested_by' => $this->parent->id,
            'payload' => ['student.address' => ['lama' => null, 'baru' => 'Jl. Baru 1']],
            'status' => 'menunggu',
            ...$attributes,
        ]);
    }

    /** @return string byte gambar JPEG sintetis */
    private function jpeg(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($image, 0, 0, $width, $height, imagecolorallocate($image, 200, 30, 30));
        ob_start();
        imagejpeg($image, null, 90);
        imagedestroy($image);

        return (string) ob_get_clean();
    }

    // ---- SEC-16: unduh lampiran KK hanya verifikator/penyetuju -----------------------------------------

    public function test_only_the_verifier_or_approver_may_download_the_attachment(): void
    {
        $request = $this->request();
        Filament::setCurrentPanel('admin');

        $this->actingAs($this->subjectTeacher);
        $this->assertFalse(ChangeRequestResource::mayDownloadAttachment($request), 'Guru mapel tidak boleh.');

        $this->actingAs($this->parent);
        $this->assertFalse(ChangeRequestResource::mayDownloadAttachment($request), 'Pemohon tidak lewat panel admin.');

        $this->actingAs($this->homeroom);
        $this->assertTrue(ChangeRequestResource::mayDownloadAttachment($request), 'Wali kelas anak itu boleh.');

        $this->actingAs($this->admin);
        $this->assertTrue(ChangeRequestResource::mayDownloadAttachment($request), 'Penyetuju boleh.');
    }

    // ---- SEC-27: file tidak yatim saat siswa dihapus -----------------------------------------------------

    public function test_deleting_a_student_removes_photo_and_request_attachments(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('siswa/foto.jpg', 'x');
        Storage::disk('local')->put('pengajuan/kk.jpg', 'y');
        $this->child->update(['photo' => 'siswa/foto.jpg']);
        $this->request(['attachment' => 'pengajuan/kk.jpg']);

        $this->child->delete();

        Storage::disk('local')->assertMissing('siswa/foto.jpg');
        Storage::disk('local')->assertMissing('pengajuan/kk.jpg');
    }

    public function test_sweeper_removes_only_old_unreferenced_attachments(): void
    {
        Storage::fake('local');
        $disk = Storage::disk('local');
        $disk->put('pengajuan/terpakai.jpg', 'a');
        $disk->put('pengajuan/yatim-lama.jpg', 'b');
        $disk->put('pengajuan/baru.jpg', 'c');
        $this->request(['attachment' => 'pengajuan/terpakai.jpg']);

        // Buat dua file terlihat "lama" (> 24 jam).
        foreach (['pengajuan/terpakai.jpg', 'pengajuan/yatim-lama.jpg'] as $old) {
            touch($disk->path($old), now()->subDays(2)->getTimestamp());
        }

        $removed = app(PrivateFileSweeper::class)->sweepChangeRequestAttachments();

        $this->assertSame(1, $removed);
        $disk->assertExists('pengajuan/terpakai.jpg');
        $disk->assertMissing('pengajuan/yatim-lama.jpg');
        $disk->assertExists('pengajuan/baru.jpg');
    }

    // ---- SEC-40: lampiran hanya dari folder pengajuan/ --------------------------------------------------

    public function test_attachment_path_outside_the_upload_folder_is_rejected(): void
    {
        $guardian = Guardian::where('user_id', $this->parent->id)->first();

        foreach (['backups/mapersis/2026-11-14.zip', 'pengajuan/../.env', '/etc/passwd'] as $path) {
            try {
                app(ChangeRequests::class)->submit($this->parent, $this->child, $guardian, ['student.address' => 'Jl. Uji'], $path);
                $this->fail("Path {$path} harus ditolak.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('attachment', $e->errors());
            }
        }

        $this->assertSame(0, ChangeRequest::count());
        app(ChangeRequests::class)->submit($this->parent, $this->child, $guardian, ['student.address' => 'Jl. Uji'], 'pengajuan/sah.jpg');
        $this->assertSame(1, ChangeRequest::count());
    }

    // ---- SEC-31: undangan kedaluwarsa dihapus -----------------------------------------------------------

    public function test_expired_unused_invitations_are_pruned_but_accepted_ones_are_kept(): void
    {
        $guardian = Guardian::first();
        $base = ['guardian_id' => $guardian->id, 'email' => 'a@b.test', 'code_hash' => 'x'];

        $stale = Invitation::create([...$base, 'token_hash' => str_repeat('a', 64), 'status' => 'terkirim', 'expires_at' => now()->subDays(40)]);
        $fresh = Invitation::create([...$base, 'token_hash' => str_repeat('b', 64), 'status' => 'terkirim', 'expires_at' => now()->subDays(3)]);
        $accepted = Invitation::create([...$base, 'token_hash' => str_repeat('c', 64), 'status' => 'diterima', 'expires_at' => now()->subDays(60)]);

        $this->artisan('model:prune', ['--model' => [Invitation::class]])->assertSuccessful();

        $this->assertNull(Invitation::find($stale->id));
        $this->assertNotNull(Invitation::find($fresh->id));
        $this->assertNotNull(Invitation::find($accepted->id));
    }

    // ---- SEC-32: identitas anak tidak ikut audit log ----------------------------------------------------

    public function test_audit_log_hides_child_identity_values(): void
    {
        $this->child->update(['birth_date' => '2016-02-03', 'nisn' => '0099887766']);

        $log = AuditLog::where('action', 'updated')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame('(disembunyikan)', $log->changes['birth_date'] ?? null);
        $this->assertSame('(disembunyikan)', $log->changes['nisn'] ?? null);
        $this->assertStringNotContainsString('2016-02-03', json_encode($log->changes));
    }

    // ---- SEC-33: kunci blind index minimal 32 byte di produksi -----------------------------------------

    public function test_blind_index_key_must_be_strong_in_production(): void
    {
        $this->app['env'] = 'production';
        config(['app.blind_index_key' => base64_encode('pendek')]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('terlalu pendek');
        SensitiveData::blindIndex('3273010101010001');
    }

    public function test_blind_index_works_with_a_proper_key_in_production(): void
    {
        $this->app['env'] = 'production';
        config(['app.blind_index_key' => base64_encode(random_bytes(32))]);

        $this->assertSame(64, strlen(SensitiveData::blindIndex('3273010101010001')));
    }

    // ---- SEC-28: preflight konfigurasi produksi ---------------------------------------------------------

    public function test_preflight_is_silent_outside_production(): void
    {
        $this->assertSame([], app(ProductionPreflight::class)->problems());
        $this->artisan('app:preflight')->assertSuccessful();
    }

    public function test_preflight_flags_unsafe_production_defaults(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.debug' => true, 'session.secure' => null, 'mail.default' => 'log', 'mail.from.address' => 'sekolah@gmail.com',
            'app.blind_index_key' => '', 'backup.backup.password' => null, 'services.turnstile.secret' => null,
        ]);

        $problems = implode("\n", app(ProductionPreflight::class)->problems());

        foreach (['APP_DEBUG', 'SESSION_SECURE_COOKIE', 'MAIL_MAILER', '.sch.id', 'BLIND_INDEX_KEY', 'BACKUP_ARCHIVE_PASSWORD', 'TURNSTILE'] as $needle) {
            $this->assertStringContainsString($needle, $problems);
        }

        $this->artisan('app:preflight')->assertFailed();
    }

    public function test_preflight_passes_with_a_safe_production_configuration(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.debug' => false, 'app.key' => 'base64:'.base64_encode(random_bytes(32)), 'session.secure' => true, 'session.http_only' => true,
            'session.driver' => 'database', 'mail.default' => 'smtp', 'mail.from.address' => 'no-reply@mapersisciganitri.sch.id',
            'app.blind_index_key' => base64_encode(random_bytes(32)), 'backup.backup.password' => 'rahasia-backup',
            'backup.notifications.mail.to' => 'operator@mapersisciganitri.sch.id', 'services.turnstile.secret' => 'secret',
            'security.csp_mode' => 'report-only',
        ]);

        $this->assertSame([], app(ProductionPreflight::class)->problems());
        $this->artisan('app:preflight')->assertSuccessful();
    }

    // ---- SEC-11: idle dan batas mutlak sesi -------------------------------------------------------------

    public function test_admin_session_expires_after_thirty_idle_minutes(): void
    {
        $session = ['auth.login_at' => now()->subMinutes(40)->getTimestamp(), 'auth.last_seen' => now()->subMinutes(EnforceSessionTimeouts::ADMIN_IDLE_MINUTES + 1)->getTimestamp()];

        $this->withSession($session)->actingAs($this->homeroom)->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_active_admin_session_keeps_working_and_refreshes_last_seen(): void
    {
        $session = ['auth.login_at' => now()->subHours(2)->getTimestamp(), 'auth.last_seen' => now()->subMinutes(10)->getTimestamp()];

        $this->withSession($session)->actingAs($this->homeroom)->get('/admin')->assertOk();
        $this->assertGreaterThan(now()->subMinute()->getTimestamp(), (int) session('auth.last_seen'));
    }

    public function test_parent_session_allows_longer_idle_but_not_beyond_two_hours(): void
    {
        $login = now()->subHours(3)->getTimestamp();

        $this->withSession(['auth.login_at' => $login, 'auth.last_seen' => now()->subMinutes(100)->getTimestamp()])
            ->actingAs($this->parent)->get('/ortu')->assertOk();

        $this->withSession(['auth.login_at' => $login, 'auth.last_seen' => now()->subMinutes(EnforceSessionTimeouts::PARENT_IDLE_MINUTES + 1)->getTimestamp()])
            ->actingAs($this->parent)->get('/ortu')->assertRedirect('/ortu/login');
    }

    public function test_session_has_an_absolute_twelve_hour_limit_even_when_active(): void
    {
        $session = ['auth.login_at' => now()->subHours(EnforceSessionTimeouts::ABSOLUTE_HOURS + 1)->getTimestamp(), 'auth.last_seen' => now()->subMinute()->getTimestamp()];

        $this->withSession($session)->actingAs($this->homeroom)->get('/admin')->assertRedirect('/admin/login');
    }

    // ---- SEC-12/13: email tak dikenal terkunci seperti akun asli ---------------------------------------

    public function test_unknown_email_gets_locked_like_a_real_account(): void
    {
        $lockout = app(LoginLockout::class);

        for ($i = 0; $i < LoginLockout::MAX_FAILURES; $i++) {
            $this->assertFalse($lockout->isUnknownEmailLocked('hantu@contoh.test'));
            $lockout->recordFailure(null, '203.0.113.'.$i, 'hantu@contoh.test');
        }

        $this->assertTrue($lockout->isUnknownEmailLocked('hantu@contoh.test'));
        $this->assertTrue($lockout->isUnknownEmailLocked(' HANTU@contoh.test '), 'Huruf besar/spasi tidak membedakan.');
        $this->assertFalse($lockout->isUnknownEmailLocked('lain@contoh.test'));
    }

    public function test_failure_counter_locks_exactly_at_the_limit(): void
    {
        $lockout = app(LoginLockout::class);

        for ($i = 0; $i < LoginLockout::MAX_FAILURES - 1; $i++) {
            $lockout->recordFailure($this->homeroom, '198.51.100.1');
        }
        $this->assertNull($this->homeroom->fresh()->locked_until);

        $lockout->recordFailure($this->homeroom, '198.51.100.1');
        $this->assertNotNull($this->homeroom->fresh()->locked_until);
    }

    // ---- SEC-23: gambar digambar ulang di server --------------------------------------------------------

    public function test_exif_and_trailing_data_are_stripped_from_uploaded_images(): void
    {
        $jpeg = $this->jpeg(400, 300);
        // Sisipkan segmen APP1 "Exif" berisi koordinat GPS palsu tepat setelah SOI, plus data di ekor file.
        $payload = "Exif\0\0GPSLatitudeRef=S;GPSLatitude=6,54,12;RAHASIA-RUMAH";
        $app1 = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;
        $dirty = substr($jpeg, 0, 2).$app1.substr($jpeg, 2).'TRAILING-SECRET-DATA';

        $this->assertStringContainsString('GPSLatitude', $dirty);

        $clean = ImageSanitizer::clean($dirty, 'image/jpeg', 1600);

        $this->assertStringNotContainsString('GPSLatitude', $clean);
        $this->assertStringNotContainsString('RAHASIA-RUMAH', $clean);
        $this->assertStringNotContainsString('TRAILING-SECRET-DATA', $clean);
        $this->assertSame([400, 300], array_slice(getimagesizefromstring($clean), 0, 2));
    }

    public function test_large_images_are_downscaled_and_format_is_kept(): void
    {
        $clean = ImageSanitizer::clean($this->jpeg(3200, 1600), 'image/jpeg', 1600);

        $info = getimagesizefromstring($clean);
        $this->assertSame(1600, $info[0]);
        $this->assertSame(800, $info[1]);
        $this->assertSame('image/jpeg', $info['mime']);
    }

    public function test_images_that_are_not_what_they_claim_or_too_large_are_rejected(): void
    {
        $bad = [
            'bukan gambar' => ['<?php echo 1; ?>', 'image/jpeg'],
            'mime tidak cocok' => [$this->jpeg(10, 10), 'image/png'],
            'format tidak didukung' => [$this->jpeg(10, 10), 'image/svg+xml'],
        ];

        foreach ($bad as $label => [$bytes, $mime]) {
            try {
                ImageSanitizer::clean($bytes, $mime);
                $this->fail("{$label} harus ditolak.");
            } catch (RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }

        // PNG 1x1 yang header IHDR-nya diubah menjadi 10000x10000 (100 MP): ditolak sebelum didekode.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGP4z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==');
        $huge = substr($png, 0, 16).pack('N', 10000).pack('N', 10000).substr($png, 24);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('terlalu besar');
        ImageSanitizer::clean($huge, 'image/png');
    }

    public function test_gallery_multiple_upload_still_works_and_stores_clean_downscaled_files(): void
    {
        Storage::fake('public');
        Filament::setCurrentPanel('admin');

        $photos = [
            UploadedFile::fake()->createWithContent('a.jpg', $this->jpeg(2400, 1200)),
            UploadedFile::fake()->createWithContent('b.jpg', $this->jpeg(800, 600)),
            UploadedFile::fake()->createWithContent('c.jpg', $this->jpeg(1000, 1000)),
        ];

        Livewire::actingAs($this->admin)
            ->test(CreateAlbum::class)
            ->fillForm(['title' => 'Upacara Bendera', 'photos' => $photos])
            ->call('create')
            ->assertHasNoFormErrors();

        $album = Album::where('title', 'Upacara Bendera')->first();
        $this->assertNotNull($album);
        $this->assertCount(3, $album->photos);

        $widths = collect($album->photos)->map(function (string $path): int {
            Storage::disk('public')->assertExists($path);

            return getimagesizefromstring(Storage::disk('public')->get($path))[0];
        })->sort()->values()->all();

        $this->assertSame([800, 1000, 1600], $widths, 'Foto 2400px dikecilkan ke 1600; yang lebih kecil tidak diperbesar.');
    }

    // ---- Temuan uji browser (14 Nov 2026) ---------------------------------------------------------------

    public function test_csp_allows_blob_workers_but_no_longer_arbitrary_remote_images(): void
    {
        $csp = $this->get('/admin/login')->headers->get('Content-Security-Policy-Report-Only');

        $this->assertStringContainsString("worker-src 'self' blob:", $csp, 'FilePond memakai Web Worker dari blob:.');
        $this->assertStringContainsString("img-src 'self' data: blob:", $csp);
        $this->assertStringNotContainsString('img-src \'self\' data: blob: https:', $csp);
    }

    public function test_default_avatar_is_generated_locally_without_third_party_requests(): void
    {
        $user = User::factory()->make(['name' => 'Cindy Ifa Sudiati']);

        $avatar = (new InitialsAvatarProvider)->get($user);

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $avatar);
        $this->assertStringNotContainsString('ui-avatars.com', $avatar);
        $this->assertStringContainsString('>CI<', base64_decode(substr($avatar, strlen('data:image/svg+xml;base64,'))));

        $this->assertSame(InitialsAvatarProvider::class, Filament::getPanel('admin')->getDefaultAvatarProvider());
        $this->assertSame(InitialsAvatarProvider::class, Filament::getPanel('ortu')->getDefaultAvatarProvider());
    }

    public function test_avatar_initials_cannot_inject_markup(): void
    {
        $avatar = (new InitialsAvatarProvider)->get(User::factory()->make(['name' => '<script>alert(1)</script> Budi']));

        $svg = base64_decode(substr($avatar, strlen('data:image/svg+xml;base64,')));
        $this->assertStringNotContainsString('<script', $svg);
    }

    public function test_profile_hides_the_empty_two_factor_section_for_super_admin_only(): void
    {
        Filament::setCurrentPanel('admin');

        $superAdmin = Livewire::actingAs($this->admin)->test(EditProfile::class)->instance();
        $this->assertNull($superAdmin->getMultiFactorAuthenticationContentComponent(), 'Super Admin tidak punya yang bisa diatur.');

        $teacher = Livewire::actingAs($this->homeroom)->test(EditProfile::class)->instance();
        $this->assertNotNull($teacher->getMultiFactorAuthenticationContentComponent(), 'Guru boleh mengaktifkan authenticator.');
    }

    public function test_change_request_attachment_photos_lose_their_exif_and_gps(): void
    {
        Storage::fake('local');
        Filament::setCurrentPanel('ortu');

        $jpeg = $this->jpeg(600, 400);
        $payload = "Exif\0\0GPSLatitudeRef=S;Make=UjiKamera;RAHASIA-RUMAH";
        $dirty = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($payload) + 2).$payload.substr($jpeg, 2);

        Livewire::actingAs($this->parent)
            ->test(RequestDataChange::class, ['student' => $this->child->ulid])
            ->set('data.student.address', 'Jl. Kenanga No. 9')
            ->set('data.attachment', UploadedFile::fake()->createWithContent('kk.jpg', $dirty))
            ->call('submit')
            ->assertHasNoErrors();

        $request = ChangeRequest::latest('id')->first();
        $this->assertNotNull($request?->attachment, 'Lampiran harus tersimpan.');
        $stored = Storage::disk('local')->get($request->attachment);

        $this->assertStringNotContainsString('GPSLatitude', $stored);
        $this->assertStringNotContainsString('UjiKamera', $stored);
        $this->assertStringNotContainsString('RAHASIA-RUMAH', $stored);
        $this->assertSame(600, getimagesizefromstring($stored)[0]);
    }

    public function test_corrupt_upload_shows_a_validation_error_instead_of_crashing(): void
    {
        Storage::fake('public');
        Filament::setCurrentPanel('admin');

        Livewire::actingAs($this->admin)
            ->test(CreateAlbum::class)
            ->fillForm(['title' => 'Rusak', 'photos' => [UploadedFile::fake()->createWithContent('x.jpg', 'ini bukan gambar sama sekali')]])
            ->call('create');

        $this->assertNull(Album::where('title', 'Rusak')->first(), 'Album dengan file rusak tidak boleh tersimpan.');
        $this->assertSame([], Storage::disk('public')->allFiles(), 'Tidak ada file yang tersimpan dari unggahan rusak.');
    }
}
