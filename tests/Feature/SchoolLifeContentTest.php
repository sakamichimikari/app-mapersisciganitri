<?php

namespace Tests\Feature;

use App\Filament\Resources\Achievements\AchievementResource;
use App\Filament\Resources\Albums\AlbumResource;
use App\Filament\Resources\Documents\DocumentResource;
use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Filament\Resources\Extracurriculars\ExtracurricularResource;
use App\Models\Achievement;
use App\Models\Album;
use App\Models\Document;
use App\Models\Extracurricular;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SchoolProfileSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Galeri, prestasi, ekstrakurikuler, unduhan (Fase 5c). */
class SchoolLifeContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, SchoolProfileSeeder::class]);
        Storage::fake('public');
    }

    public function test_public_pages_show_only_published_items(): void
    {
        Achievement::create(['title' => 'Juara 1 Pidato Bahasa Sunda', 'level' => 'kota', 'achieved_on' => '2026-10-01', 'achiever' => 'Tim Kelas 5']);
        Achievement::create(['title' => 'Prestasi Draf', 'level' => 'kota', 'achieved_on' => '2026-10-01', 'is_published' => false]);
        Extracurricular::create(['name' => 'Pramuka', 'schedule' => 'Jumat, 14.00', 'description' => '<p>Siaga</p><script>alert(1)</script>']);
        $album = Album::create(['title' => 'Upacara 17 Agustus', 'photos' => ['galeri/a.jpg', 'galeri/b.jpg']]);
        Album::create(['title' => 'Album Tersembunyi', 'photos' => ['galeri/c.jpg'], 'is_published' => false]);

        $this->get('/prestasi')->assertOk()->assertSee('Juara 1 Pidato Bahasa Sunda')->assertSee('Tingkat Kota')->assertDontSee('Prestasi Draf');
        $this->get('/prestasi?tingkat=nasional')->assertOk()->assertDontSee('Juara 1 Pidato Bahasa Sunda');
        $this->get('/ekstrakurikuler')->assertOk()->assertSee('Pramuka')->assertSee('Jumat, 14.00')->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/galeri')->assertOk()->assertSee('Upacara 17 Agustus')->assertSee('2 foto')->assertDontSee('Album Tersembunyi');
        $this->get(route('galeri.show', $album))->assertOk()->assertSee('Foto 2 dari 2', false);
        $this->get('/galeri/album-tersembunyi')->assertNotFound();
        $this->get('/')->assertOk()->assertSee('Kesiswaan');
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('galeri.show', $album));
    }

    public function test_documents_download_as_attachment_with_clean_name_and_counter(): void
    {
        Storage::disk('public')->put('dokumen/acak123.pdf', '%PDF-1.4 contoh');
        $document = Document::create(['title' => 'Kalender Pendidikan 2026/2027', 'category' => 'kurikulum', 'file' => 'dokumen/acak123.pdf', 'original_name' => 'kalender FINAL (2).pdf']);
        Document::create(['title' => 'Dokumen Draf', 'file' => 'dokumen/x.pdf', 'is_published' => false]);
        $updatedAt = $document->updated_at;

        $this->get('/unduhan')->assertOk()->assertSee('Kalender Pendidikan 2026/2027')->assertSee('PDF')->assertDontSee('Dokumen Draf');

        $response = $this->get(route('unduhan.download', $document))->assertOk();
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('kalender-pendidikan-20262027.pdf', $response->headers->get('Content-Disposition'));
        $this->assertSame(1, $document->fresh()->download_count);
        $this->assertEquals($updatedAt, $document->fresh()->updated_at);

        $this->get('/unduhan/dokumen-draf')->assertNotFound();
    }

    public function test_files_are_removed_when_replaced_or_deleted(): void
    {
        Storage::disk('public')->put('galeri/a.jpg', 'x');
        Storage::disk('public')->put('galeri/b.jpg', 'x');
        Storage::disk('public')->put('prestasi/p.jpg', 'x');

        $album = Album::create(['title' => 'Lomba', 'photos' => ['galeri/a.jpg', 'galeri/b.jpg']]);
        $album->update(['photos' => ['galeri/b.jpg']]);
        Storage::disk('public')->assertMissing('galeri/a.jpg');
        Storage::disk('public')->assertExists('galeri/b.jpg');

        $album->delete();
        Storage::disk('public')->assertMissing('galeri/b.jpg');

        Achievement::create(['title' => 'Juara', 'level' => 'sekolah', 'achieved_on' => '2026-10-01', 'image' => 'prestasi/p.jpg'])->delete();
        Storage::disk('public')->assertMissing('prestasi/p.jpg');
    }

    public function test_content_admin_manages_new_sections_but_teachers_cannot(): void
    {
        Filament::setCurrentPanel('admin');
        $admin = User::factory()->create();
        $admin->assignRole(Roles::ADMIN_KONTEN);
        $teacher = User::factory()->create();
        $teacher->assignRole(Roles::WALI_KELAS);

        $this->actingAs($admin);
        foreach ([AlbumResource::class, AchievementResource::class, ExtracurricularResource::class, DocumentResource::class] as $resource) {
            $this->assertTrue($resource::canCreate(), $resource);
        }
        $this->get('/admin/unduhan')->assertOk();

        $this->actingAs($teacher);
        foreach ([AlbumResource::class, AchievementResource::class, ExtracurricularResource::class, DocumentResource::class] as $resource) {
            $this->assertFalse($resource::canViewAny(), $resource);
        }
    }

    public function test_document_upload_rejects_html_files(): void
    {
        Filament::setCurrentPanel('admin');
        $admin = User::factory()->create();
        $admin->assignRole(Roles::ADMIN_KONTEN);
        $this->actingAs($admin);

        Livewire::test(CreateDocument::class)
            ->fillForm([
                'title' => 'Berbahaya',
                'category' => 'umum',
                'file' => UploadedFile::fake()->createWithContent('jahat.html', '<script>alert(1)</script>'),
            ])
            ->call('create')
            ->assertHasFormErrors(['file']);

        $this->assertSame(0, Document::count());
    }
}
