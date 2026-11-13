<?php

namespace Tests\Feature;

use App\Backup\GoogleDriveClient;
use App\Backup\OffsiteBackup;
use App\Filament\Pages\BackupStatus;
use App\Mail\OffsiteBackupStale;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Salinan backup ke Google Drive sekolah (docs 06 §4, SEC-08). Semua panggilan ke Google dipalsukan. */
class OffsiteBackupTest extends TestCase
{
    use RefreshDatabase;

    private string $backupName;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('backups');
        Storage::fake('local');
        Http::preventStrayRequests();

        config([
            'services.google_drive' => ['client_id' => 'cid', 'client_secret' => 'csecret', 'refresh_token' => 'rtoken', 'folder_id' => 'folder123'],
            'backup.notifications.mail.to' => 'operator@sekolah.test',
        ]);

        $this->backupName = '2026-11-14-01-30-00.zip';
        Storage::disk('backups')->put(config('backup.backup.name').'/'.$this->backupName, str_repeat('x', 1024));
    }

    private function fakeGoogle(array $existing = []): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'atoken', 'expires_in' => 3599]),
            'www.googleapis.com/drive/v3/files?*' => Http::response(['files' => $existing]),
            'www.googleapis.com/upload/drive/v3/files?uploadType=resumable*' => Http::response([], 200, ['Location' => 'https://www.googleapis.com/upload/session/abc']),
            'www.googleapis.com/upload/session/abc' => Http::response(['id' => 'newfile']),
            'www.googleapis.com/drive/v3/files/*' => Http::response(null, 204),
        ]);
    }

    public function test_uploads_newest_backup_and_removes_old_drive_copies(): void
    {
        $this->fakeGoogle([
            ['id' => 'old', 'name' => 'lama.zip', 'createdTime' => now()->subDays(40)->toIso8601String()],
            ['id' => 'recent', 'name' => 'baru.zip', 'createdTime' => now()->subDays(3)->toIso8601String()],
        ]);

        $result = app(OffsiteBackup::class)->sync();

        $this->assertSame($this->backupName, $result['uploaded']);
        $this->assertSame(1, $result['deleted']);
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/files/old'));
        Http::assertNotSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/files/recent'));
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r->header('Content-Range')[0] === 'bytes 0-1023/1024');
        // Hanya izin drive.file yang diminta (aplikasi tidak bisa membaca isi Drive sekolah lainnya).
        $this->assertStringContainsString(urlencode(GoogleDriveClient::SCOPE), (new GoogleDriveClient('cid', 'csecret'))->authorizationUrl());
        $this->assertFalse(app(OffsiteBackup::class)->isStale());
    }

    public function test_does_not_upload_twice(): void
    {
        $this->fakeGoogle([['id' => 'x', 'name' => $this->backupName, 'createdTime' => now()->toIso8601String()]]);

        $this->assertNull(app(OffsiteBackup::class)->sync()['uploaded']);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'uploadType=resumable'));
    }

    public function test_failure_is_recorded_and_operator_is_warned(): void
    {
        Mail::fake();
        Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);

        app(OffsiteBackup::class)->syncSafely();

        $status = app(OffsiteBackup::class)->status();
        $this->assertStringContainsString('invalid_grant', $status['last_error']);
        $this->assertStringNotContainsString('rtoken', $status['last_error'], 'Token tidak boleh tercatat');
        $this->assertFalse(app(OffsiteBackup::class)->monitor());
        Mail::assertSent(OffsiteBackupStale::class, fn ($mail) => $mail->hasTo('operator@sekolah.test'));
    }

    public function test_nothing_happens_when_not_configured(): void
    {
        config(['services.google_drive.refresh_token' => null]);

        app(OffsiteBackup::class)->syncSafely();
        $this->assertTrue(app(OffsiteBackup::class)->monitor());
        Http::assertNothingSent();
    }

    public function test_status_page_is_for_super_admin_only(): void
    {
        $this->seed(RoleSeeder::class);
        Filament::setCurrentPanel('admin');

        $head = User::factory()->create();
        $head->assignRole(Roles::KEPALA_SEKOLAH);
        $this->actingAs($head);
        $this->assertFalse(BackupStatus::canAccess());

        $admin = User::factory()->create();
        $admin->assignRole(Roles::SUPER_ADMIN);
        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->actingAs($admin);
        $this->get('/admin/status-backup')->assertOk()->assertSee('Backup di server')->assertSee('Perlu dicek');
    }
}
