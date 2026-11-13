<?php

namespace Tests\Feature;

use App\Academic\StudentImport;
use App\Models\Achievement;
use App\Models\Document;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\SchoolProfile;
use App\Models\Staff;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SchoolProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Perbaikan temuan audit pada konten publik & ekspor: SEC-21, 22, 24, 36, 47, 49, 51. */
class ContentHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, SchoolProfileSeeder::class]);
        Storage::fake('public');
    }

    public function test_sec21_download_extension_comes_from_stored_file_not_client_name(): void
    {
        Storage::disk('public')->put('dokumen/abc.pdf', '%PDF-1.4');
        $doc = Document::create(['title' => 'Formulir Daftar Ulang', 'file' => 'dokumen/abc.pdf', 'original_name' => 'formulir.hta']);

        $this->assertSame('formulir-daftar-ulang.pdf', $doc->downloadName());
        $this->assertSame('PDF', $doc->extension());

        Storage::disk('public')->put('dokumen/jahat.hta', 'x');
        $bad = Document::create(['title' => 'Jahat', 'file' => 'dokumen/jahat.hta']);
        $this->get(route('unduhan.download', $bad))->assertNotFound();
    }

    public function test_sec51_download_is_not_cached_and_sec47_counter_counts_once_per_ip(): void
    {
        Storage::disk('public')->put('dokumen/abc.pdf', '%PDF-1.4');
        $doc = Document::create(['title' => 'Kalender', 'file' => 'dokumen/abc.pdf']);

        $response = $this->get(route('unduhan.download', $doc))->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->get(route('unduhan.download', $doc))->assertOk();

        $this->assertSame(1, $doc->fresh()->download_count);
    }

    public function test_sec47_public_pages_are_rate_limited(): void
    {
        Storage::disk('public')->put('dokumen/abc.pdf', '%PDF-1.4');
        $doc = Document::create(['title' => 'Kalender', 'file' => 'dokumen/abc.pdf']);

        foreach (range(1, 20) as $i) {
            $this->get(route('unduhan.download', $doc))->assertOk();
        }
        $this->get(route('unduhan.download', $doc))->assertStatus(429);
    }

    public function test_sec49_array_query_parameters_do_not_crash_and_search_is_bounded(): void
    {
        Post::create(['title' => 'Diskon 50% Seragam', 'body' => '<p>x</p>', 'is_published' => true, 'published_at' => now()->subDay()]);
        Post::create(['title' => 'Lomba Pidato', 'body' => '<p>x</p>', 'is_published' => true, 'published_at' => now()->subDay()]);

        $this->get('/berita?cari[]=x')->assertOk();
        $this->get('/prestasi?tingkat[]=kota')->assertOk();
        $this->get('/berita?cari='.str_repeat('a', 5000))->assertOk();
        // "_" bukan wildcard lagi: tidak cocok dengan semua judul.
        $this->get('/berita?cari=_')->assertOk()->assertDontSee('Lomba Pidato');
    }

    public function test_sec22_import_strips_formula_prefixes_but_keeps_phone_numbers(): void
    {
        $this->assertSame('HYPERLINK("http://jahat")', StudentImport::stripFormula('=HYPERLINK("http://jahat")'));
        $this->assertSame('SUM(A1)', StudentImport::stripFormula('@SUM(A1)'));
        $this->assertSame('cmd|x', StudentImport::stripFormula('+cmd|x'));
        $this->assertSame('+62 812 3456 7890', StudentImport::stripFormula('+62 812 3456 7890'));
        $this->assertSame('-', StudentImport::stripFormula('-'));
        $this->assertSame('Jl. Gunung Batu', StudentImport::stripFormula('Jl. Gunung Batu'));
    }

    public function test_sec24_files_of_older_content_types_are_removed_too(): void
    {
        $disk = Storage::disk('public');
        foreach (['berita/a.jpg', 'berita/lampiran/b.jpg', 'berita/lampiran/c.jpg', 'guru/g.jpg', 'agenda/e.jpg', 'galeri/milik-album-lain.jpg', 'sekolah/logo-lama.png', 'sekolah/logo-baru.png'] as $path) {
            $disk->put($path, 'x');
        }

        $post = Post::create([
            'title' => 'Kegiatan', 'cover_image' => 'berita/a.jpg', 'is_published' => true, 'published_at' => now(),
            'body' => '<p>a</p><img src="/storage/berita/lampiran/b.jpg"><img src="http://localhost/storage/berita/lampiran/c.jpg">'
                // Path milik konten lain yang disisipkan ke HTML tidak boleh ikut terhapus.
                .'<img src="/storage/galeri/milik-album-lain.jpg">',
        ]);

        $post->update(['body' => '<p>a</p><img src="http://localhost/storage/berita/lampiran/c.jpg">']);
        $disk->assertMissing('berita/lampiran/b.jpg');
        $disk->assertExists('berita/lampiran/c.jpg');

        $post->delete();
        $disk->assertMissing('berita/a.jpg');
        $disk->assertMissing('berita/lampiran/c.jpg');
        $disk->assertExists('galeri/milik-album-lain.jpg');

        Staff::create(['name' => 'Guru', 'position' => 'Guru', 'group' => 'guru', 'photo' => 'guru/g.jpg'])->delete();
        $disk->assertMissing('guru/g.jpg');

        Event::create(['title' => 'Rapat', 'starts_at' => now(), 'cover_image' => 'agenda/e.jpg'])->delete();
        $disk->assertMissing('agenda/e.jpg');

        $profile = SchoolProfile::current();
        $profile->update(['logo' => 'sekolah/logo-lama.png']);
        $profile->update(['logo' => 'sekolah/logo-baru.png']);
        $disk->assertMissing('sekolah/logo-lama.png');
        $disk->assertExists('sekolah/logo-baru.png');
    }

    public function test_sec24_upload_path_outside_own_folder_is_never_deleted(): void
    {
        Storage::disk('public')->put('galeri/foto-lain.jpg', 'x');

        Achievement::create(['title' => 'Juara', 'level' => 'kota', 'achieved_on' => '2026-10-01', 'image' => 'galeri/foto-lain.jpg'])->delete();
        Page::create(['title' => 'Fasilitas', 'body' => '<img src="/storage/galeri/foto-lain.jpg">'])->delete();

        Storage::disk('public')->assertExists('galeri/foto-lain.jpg');
    }

    public function test_sec36_htaccess_protects_public_storage(): void
    {
        $htaccess = file_get_contents(storage_path('app/public/.htaccess'));

        $this->assertStringContainsString('Options -Indexes', $htaccess);
        $this->assertStringContainsString('/storage/dokumen/', $htaccess);
        $this->assertMatchesRegularExpression('/^Options -Indexes$/m', file_get_contents(public_path('.htaccess')));
    }
}
