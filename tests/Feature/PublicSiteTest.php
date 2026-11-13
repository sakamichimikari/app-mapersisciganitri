<?php

namespace Tests\Feature;

use App\Livewire\ContactForm;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\Staff;
use Database\Seeders\DemoContentSeeder;
use Database\Seeders\SchoolProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Website publik (docs 01 §3.1, 03 §1). */
class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SchoolProfileSeeder::class, DemoContentSeeder::class]);
    }

    public function test_every_public_page_renders(): void
    {
        $post = Post::published()->first();
        $event = Event::first();

        foreach (['/', '/profil', '/guru-dan-staf', '/berita', '/berita?cari=pidato', '/agenda', '/pengumuman', '/spmb', '/kontak', '/halaman/sarana-prasarana', "/berita/{$post->slug}", "/agenda/{$event->slug}", '/berita/kategori/prestasi'] as $url) {
            $this->get($url)->assertOk()->assertSee('SDN 110 Pasirkaliki', false);
        }
    }

    public function test_home_shows_school_data_and_important_announcement(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Jl. Gunung Batu No. 30A')
            ->assertSee('(022) 6613553')
            ->assertSee('Sekolah libur pada Hari Guru Nasional')
            ->assertSee('Berita Terbaru')
            ->assertSee('Sambutan Kepala Sekolah');
    }

    public function test_draft_and_scheduled_posts_are_hidden(): void
    {
        $draft = Post::create(['title' => 'Berita draf rahasia', 'body' => '<p>x</p>', 'is_published' => false]);
        $scheduled = Post::create(['title' => 'Berita terjadwal besok', 'body' => '<p>x</p>', 'is_published' => true, 'published_at' => now()->addDay()]);

        $this->get('/berita')->assertDontSee('Berita draf rahasia')->assertDontSee('Berita terjadwal besok');
        $this->get("/berita/{$draft->slug}")->assertNotFound();
        $this->get("/berita/{$scheduled->slug}")->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee($draft->slug)->assertDontSee($scheduled->slug);

        $this->travel(2)->days();
        $this->get("/berita/{$scheduled->slug}")->assertOk();
    }

    public function test_rich_text_is_sanitized_before_saving(): void
    {
        $post = Post::create([
            'title' => 'Uji XSS',
            'body' => '<p>Aman</p><script>alert(1)</script><img src=x onerror="alert(2)"><a href="javascript:alert(3)">klik</a>',
            'is_published' => true,
        ]);

        $this->assertStringNotContainsString('<script', $post->body);
        $this->assertStringNotContainsString('onerror', $post->body);
        $this->assertStringNotContainsString('javascript:', $post->body);
        $this->get("/berita/{$post->slug}")->assertOk()->assertDontSee('alert(1)', false);
    }

    public function test_unpublished_pages_and_events_are_hidden(): void
    {
        $page = Page::create(['title' => 'Halaman tersembunyi', 'body' => '<p>x</p>', 'is_published' => false]);
        $event = Event::create(['title' => 'Agenda tersembunyi', 'starts_at' => now()->addDay(), 'is_published' => false]);

        $this->get("/halaman/{$page->slug}")->assertNotFound();
        $this->get("/agenda/{$event->slug}")->assertNotFound();
        $this->get('/agenda')->assertDontSee('Agenda tersembunyi');
    }

    public function test_staff_photo_is_only_shown_with_consent(): void
    {
        Staff::create(['name' => 'Guru Tanpa Izin', 'position' => 'Guru', 'photo' => 'guru/tanpa-izin.jpg', 'photo_consent' => false]);
        Staff::create(['name' => 'Guru Dengan Izin', 'position' => 'Guru', 'photo' => 'guru/dengan-izin.jpg', 'photo_consent' => true]);
        Staff::create(['name' => 'Guru Disembunyikan', 'position' => 'Guru', 'is_public' => false]);

        $this->get('/guru-dan-staf')
            ->assertSee('Guru Tanpa Izin')
            ->assertDontSee('tanpa-izin.jpg')
            ->assertSee('dengan-izin.jpg')
            ->assertDontSee('Guru Disembunyikan');
    }

    public function test_sitemap_and_robots(): void
    {
        $post = Post::published()->first();

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('berita.show', $post), false);

        $this->assertStringContainsString('Disallow: /admin', file_get_contents(public_path('robots.txt')));
    }

    public function test_contact_form_stores_message(): void
    {
        $component = Livewire::test(ContactForm::class);
        $this->travel(5)->seconds();

        $component
            ->set('name', 'Ibu Sari')
            ->set('contact', 'sari@contoh.test')
            ->set('subject', 'Pindah sekolah')
            ->set('message', 'Bagaimana prosedur pindah sekolah ke SDN 110?')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        $message = ContactMessage::sole();
        $this->assertSame('Ibu Sari', $message->name);
        $this->assertSame('baru', $message->status);
    }

    public function test_contact_form_validates_input(): void
    {
        $component = Livewire::test(ContactForm::class);
        $this->travel(5)->seconds();

        $component->set('message', 'pendek')->call('send')
            ->assertHasErrors(['name', 'contact', 'message']);

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_bots_are_silently_ignored(): void
    {
        // Honeypot terisi.
        $component = Livewire::test(ContactForm::class);
        $this->travel(5)->seconds();
        $component->set('name', 'Bot')->set('contact', 'bot@x.test')->set('message', 'Promo murah sekali, klik sekarang!')
            ->set('website', 'http://spam.test')->call('send')->assertSet('sent', true);

        // Terlalu cepat (< 3 detik setelah form tampil).
        Livewire::test(ContactForm::class)
            ->set('name', 'Bot')->set('contact', 'bot@x.test')->set('message', 'Promo murah sekali, klik sekarang!')
            ->call('send')->assertSet('sent', true);

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_contact_form_is_rate_limited_per_ip(): void
    {
        for ($i = 0; $i < ContactForm::MAX_PER_WINDOW; $i++) {
            $component = Livewire::test(ContactForm::class);
            $this->travel(5)->seconds();
            $component->set('name', "Pengirim {$i}")->set('contact', 'a@b.test')->set('message', 'Pesan yang cukup panjang untuk lolos validasi.')->call('send');
        }

        $component = Livewire::test(ContactForm::class);
        $this->travel(5)->seconds();
        $component->set('name', 'Kelebihan')->set('contact', 'a@b.test')->set('message', 'Pesan yang cukup panjang untuk lolos validasi.')
            ->call('send')->assertHasErrors('message');

        $this->assertSame(ContactForm::MAX_PER_WINDOW, ContactMessage::count());
    }

    public function test_contact_message_content_is_not_copied_into_audit_log(): void
    {
        ContactMessage::create(['name' => 'Pak Budi', 'contact' => '0812345678', 'message' => 'Isi pesan rahasia', 'ip' => '10.0.0.1']);

        $json = json_encode(AuditLog::pluck('changes'));
        $this->assertStringNotContainsString('Pak Budi', $json);
        $this->assertStringNotContainsString('0812345678', $json);
        $this->assertStringNotContainsString('Isi pesan rahasia', $json);
    }
}
