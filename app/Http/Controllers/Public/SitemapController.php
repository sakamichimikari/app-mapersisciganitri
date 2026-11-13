<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Http\Response;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/** sitemap.xml untuk mesin pencari (docs 04 §2). Hanya konten publik. */
class SitemapController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('throttle:30,1')]; // SEC-47
    }

    public function __invoke(): Response
    {
        $urls = collect([
            ['loc' => route('home'), 'lastmod' => null],
            ['loc' => route('profil'), 'lastmod' => null],
            ['loc' => route('guru.index'), 'lastmod' => null],
            ['loc' => route('berita.index'), 'lastmod' => null],
            ['loc' => route('agenda.index'), 'lastmod' => null],
            ['loc' => route('pengumuman.index'), 'lastmod' => null],
            ['loc' => route('prestasi.index'), 'lastmod' => null],
            ['loc' => route('ekskul.index'), 'lastmod' => null],
            ['loc' => route('galeri.index'), 'lastmod' => null],
            ['loc' => route('unduhan.index'), 'lastmod' => null],
            ['loc' => route('spmb'), 'lastmod' => null],
            ['loc' => route('kontak'), 'lastmod' => null],
        ])
            ->merge(Post::published()->latest('published_at')->get(['slug', 'updated_at'])
                ->map(fn (Post $post) => ['loc' => route('berita.show', $post), 'lastmod' => $post->updated_at]))
            ->merge(Event::published()->latest('starts_at')->limit(200)->get(['slug', 'updated_at'])
                ->map(fn (Event $event) => ['loc' => route('agenda.show', $event), 'lastmod' => $event->updated_at]))
            ->merge(Album::published()->get(['slug', 'updated_at'])
                ->map(fn (Album $album) => ['loc' => route('galeri.show', $album), 'lastmod' => $album->updated_at]))
            ->merge(Page::published()->get(['slug', 'updated_at'])
                ->map(fn (Page $page) => ['loc' => route('halaman.show', $page), 'lastmod' => $page->updated_at]));

        return response()
            ->view('site.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
