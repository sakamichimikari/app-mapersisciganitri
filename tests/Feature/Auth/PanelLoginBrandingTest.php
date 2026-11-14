<?php

namespace Tests\Feature\Auth;

use App\Models\SchoolProfile;
use Database\Seeders\SchoolProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelLoginBrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SchoolProfileSeeder::class);
        Filament::setCurrentPanel('admin');
    }

    public function test_admin_and_parent_login_pages_show_full_school_name_and_uploaded_logo(): void
    {
        $school = SchoolProfile::query()->firstOrFail();
        $school->update(['logo' => 'sekolah/logo-sekolah.png']);

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Admin, Guru/Staff')
            ->assertSee('SDN 110 PASIRKALIKI KOMARABUDI')
            ->assertSee('Logo '.$school->name)
            ->assertSee('sekolah/logo-sekolah.png');

        $this->get('/ortu/login')
            ->assertOk()
            ->assertSee('Orang Tua')
            ->assertSee('SDN 110 PASIRKALIKI KOMARABUDI')
            ->assertSee('Logo '.$school->name)
            ->assertSee('sekolah/logo-sekolah.png');
    }
}
