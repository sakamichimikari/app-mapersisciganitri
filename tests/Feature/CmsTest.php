<?php

namespace Tests\Feature;

use App\Filament\Pages\SchoolProfileSettings;
use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\SchoolProfile;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SchoolProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** CMS di panel admin (docs 04 §3) + izin per role (Roles::defaultPermissions). */
class CmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, SchoolProfileSeeder::class]);
        Filament::setCurrentPanel('admin');
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    /** @return array<string, array{0: string}> */
    public static function cmsPages(): array
    {
        return [
            'berita' => ['/admin/berita'],
            'tulis berita' => ['/admin/berita/buat'],
            'kategori' => ['/admin/kategori-berita'],
            'agenda' => ['/admin/agenda'],
            'pengumuman' => ['/admin/pengumuman'],
            'gambar beranda' => ['/admin/gambar-beranda'],
            'halaman' => ['/admin/halaman'],
            'guru dan staf' => ['/admin/guru-dan-staf'],
            'info spmb' => ['/admin/info-spmb'],
            'pesan' => ['/admin/pesan'],
            'profil sekolah' => ['/admin/profil-sekolah'],
        ];
    }

    #[DataProvider('cmsPages')]
    public function test_content_admin_can_open_every_cms_page(string $url): void
    {
        $this->actingAs($this->user(Roles::ADMIN_KONTEN))->get($url)->assertOk();
    }

    #[DataProvider('cmsPages')]
    public function test_teachers_cannot_open_cms_pages(string $url): void
    {
        $this->actingAs($this->user(Roles::WALI_KELAS))->get($url)->assertForbidden();
    }

    public function test_headmaster_can_view_but_not_write_news(): void
    {
        $kepsek = $this->user(Roles::KEPALA_SEKOLAH);

        $this->actingAs($kepsek)->get('/admin/berita')->assertOk();
        $this->actingAs($kepsek)->get('/admin/berita/buat')->assertForbidden();
        $this->actingAs($kepsek)->get('/admin/profil-sekolah')->assertOk();
    }

    public function test_creating_a_post_sets_author_slug_and_excerpt(): void
    {
        $admin = $this->user(Roles::ADMIN_KONTEN);
        $this->actingAs($admin);

        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'Peringatan Hari Pahlawan',
                'body' => '<p>Seluruh siswa mengikuti upacara.</p><p>Kegiatan berjalan tertib.</p>',
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::sole();
        $this->assertSame($admin->id, $post->author_id);
        $this->assertSame('peringatan-hari-pahlawan', $post->slug);
        $this->assertSame('Seluruh siswa mengikuti upacara. Kegiatan berjalan tertib.', $post->excerpt);
        $this->assertNotNull($post->published_at);
        $this->get("/berita/{$post->slug}")->assertOk();
    }

    public function test_school_profile_can_be_updated_by_content_admin_only(): void
    {
        $this->actingAs($this->user(Roles::ADMIN_KONTEN));

        Livewire::test(SchoolProfileSettings::class)
            ->set('data.headmaster_name', 'Drs. Contoh Nama')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Drs. Contoh Nama', SchoolProfile::sole()->headmaster_name);
        $this->get('/profil')->assertSee('Drs. Contoh Nama');

        // Role yang hanya boleh melihat (tanpa Update:SchoolProfile) tidak bisa menyimpan.
        $viewer = User::factory()->create();
        $viewer->assignRole(Role::create(['name' => 'pengamat', 'guard_name' => 'web'])
            ->givePermissionTo(['ViewAny:SchoolProfile']));
        $viewer->assignRole(Roles::GURU_MAPEL); // agar boleh masuk panel admin

        $this->actingAs($viewer);
        Livewire::test(SchoolProfileSettings::class)->call('save')->assertForbidden();
        $this->assertSame('Drs. Contoh Nama', SchoolProfile::sole()->fresh()->headmaster_name);
    }

    public function test_opening_a_message_marks_it_read_and_renders_plain_text(): void
    {
        $message = ContactMessage::create([
            'name' => 'Pengirim',
            'contact' => 'a@b.test',
            'message' => "<script>alert('x')</script>\nBaris kedua",
        ]);

        $this->actingAs($this->user(Roles::ADMIN_KONTEN));

        Livewire::test(ViewContactMessage::class, ['record' => $message->getKey()])
            ->assertSee('Baris kedua')
            ->assertDontSee("<script>alert('x')</script>", false);

        $this->assertSame('dibaca', $message->fresh()->status);
    }
}
