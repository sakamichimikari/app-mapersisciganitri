<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_teacher_is_redirected_home_from_parent_login_and_panel(): void
    {
        $teacher = User::factory()->create();
        $teacher->assignRole(Roles::WALI_KELAS);

        Filament::setCurrentPanel('ortu');

        $this->actingAs($teacher)->get('/ortu/login')->assertRedirect(route('home'));
        $this->actingAs($teacher)->get('/ortu')->assertRedirect(route('home'));
    }

    public function test_parent_logout_redirects_to_public_home(): void
    {
        $parent = User::factory()->create();
        $parent->assignRole(Roles::ORTU);

        Filament::setCurrentPanel('ortu');

        $this->actingAs($parent)
            ->post('/ortu/logout')
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }
}
