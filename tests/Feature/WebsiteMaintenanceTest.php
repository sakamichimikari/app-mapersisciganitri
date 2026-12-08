<?php

namespace Tests\Feature;

use App\Filament\Pages\WebsiteMaintenanceSettings;
use App\Models\User;
use App\Support\Roles;
use App\Support\WebsiteMaintenance;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WebsiteMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        config(['services.psb.url' => 'https://psb.contoh.test']);
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function nyalakan(?string $pesan = null, ?string $sampai = null): void
    {
        app(WebsiteMaintenance::class)->set(true, $pesan, $sampai, null);
    }

    public function test_website_tampil_normal_saat_mode_perawatan_mati(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Website Sedang Diperbarui');
    }

    public function test_pengunjung_melihat_halaman_perawatan_yang_tetap_memuat_info_spmb(): void
    {
        $this->nyalakan('Sedang input data santri baru.', 'Senin pagi');

        foreach (['/', '/berita', '/profil', '/kontak'] as $url) {
            $this->get($url)
                ->assertStatus(503)
                ->assertHeader('Retry-After', '3600')
                ->assertSee('Website Sedang Diperbarui')
                ->assertSee('Sedang input data santri baru.')
                ->assertSee('Senin pagi')
                ->assertSee('Buka Info SPMB')
                ->assertSee('href="https://psb.contoh.test"', false);
        }

        $this->assertStringContainsString('no-store', $this->get('/')->headers->get('Cache-Control'));
        $this->get('/spmb')->assertRedirect('https://psb.contoh.test');
    }

    public function test_panel_admin_tidak_terpengaruh_mode_perawatan(): void
    {
        $this->nyalakan();

        $this->get('/admin/login')->assertOk();
    }

    public function test_staf_bisa_pratinjau_website_lewat_tombol_pratinjau(): void
    {
        $this->nyalakan();
        $guru = $this->staff(Roles::GURU_MAPEL);

        $response = $this->actingAs($guru)->get(route('pratinjau.mulai'));
        $response->assertRedirect(route('home'));
        $cookie = collect($response->headers->getCookies())->firstWhere(fn ($c) => $c->getName() === WebsiteMaintenance::COOKIE);
        $this->assertNotNull($cookie);

        // Halaman publik tanpa sesi: izin pratinjau dibawa cookie, bukan login.
        auth()->logout();
        // Nilai di respons sudah dienkripsi EncryptCookies, persis seperti yang dikirim balik peramban.
        $this->withUnencryptedCookie(WebsiteMaintenance::COOKIE, $cookie->getValue())
            ->get('/')
            ->assertOk()
            ->assertSee('Mode pratinjau.')
            ->assertSee('Keluar pratinjau')
            ->assertDontSee('Website Sedang Diperbarui');
    }

    public function test_cookie_pratinjau_palsu_kedaluwarsa_atau_milik_ortu_ditolak(): void
    {
        $this->nyalakan();
        $ortu = $this->staff(Roles::ORTU);
        $guru = $this->staff(Roles::GURU_MAPEL);

        $cookies = [
            'palsu' => 'bukan-cookie-sah',
            'ortu' => \Illuminate\Support\Facades\Crypt::encryptString($ortu->id.'|'.now()->addHour()->getTimestamp()),
            'kedaluwarsa' => \Illuminate\Support\Facades\Crypt::encryptString($guru->id.'|'.now()->subMinute()->getTimestamp()),
        ];

        foreach ($cookies as $jenis => $nilai) {
            $this->withCookie(WebsiteMaintenance::COOKIE, $nilai)->get('/')->assertStatus(503, $jenis);
        }

        // Akun yang dinonaktifkan kehilangan pratinjau walau cookie masih berlaku.
        $sah = \Illuminate\Support\Facades\Crypt::encryptString($guru->id.'|'.now()->addHour()->getTimestamp());
        $this->withCookie(WebsiteMaintenance::COOKIE, $sah)->get('/')->assertOk();
        $guru->forceFill(['status' => 'inactive'])->save();
        $this->withCookie(WebsiteMaintenance::COOKIE, $sah)->get('/')->assertStatus(503);
    }

    public function test_tamu_yang_membuka_tombol_pratinjau_diarahkan_ke_login(): void
    {
        $this->get(route('pratinjau.mulai'))->assertRedirect(Filament::getPanel('admin')->getLoginUrl());
    }

    public function test_hanya_super_admin_dan_admin_konten_yang_bisa_mengatur(): void
    {
        foreach ([Roles::SUPER_ADMIN => true, Roles::ADMIN_KONTEN => true, Roles::KEPALA_SEKOLAH => false, Roles::GURU_MAPEL => false] as $role => $boleh) {
            $this->actingAs($this->staff($role));
            Filament::setCurrentPanel(Filament::getPanel('admin'));
            $this->assertSame($boleh, WebsiteMaintenanceSettings::canAccess(), $role);
        }
    }

    public function test_admin_menyalakan_dan_mematikan_dari_panel(): void
    {
        $admin = $this->staff(Roles::ADMIN_KONTEN);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(WebsiteMaintenanceSettings::class)
            ->callAction('enable', data: ['message' => 'Libur semester, data diperbarui.', 'until' => '5 Januari'])
            ->assertHasNoActionErrors();

        $state = app(WebsiteMaintenance::class)->state();
        $this->assertTrue($state['active']);
        $this->assertSame('Libur semester, data diperbarui.', $state['message']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'website.maintenance_on', 'actor_id' => $admin->id]);

        Livewire::test(WebsiteMaintenanceSettings::class)->callAction('disable');

        $this->assertFalse(app(WebsiteMaintenance::class)->active());
        $this->get('/')->assertOk();
    }
}
