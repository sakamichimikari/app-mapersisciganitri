<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Achievement;
use App\Models\Album;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Document;
use App\Models\Event;
use App\Models\Extracurricular;
use App\Models\Page;
use App\Models\Post;
use App\Models\Slide;
use App\Models\SpmbInfo;
use App\Models\Staff;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Halaman website publik (docs 03 §1). Profil sekolah dibagikan ke semua view oleh SiteComposer. */
class SiteController extends Controller implements HasMiddleware
{
    /** Batas akses per IP (SEC-47): halaman 120/menit, unduhan dokumen 20/menit. */
    public static function middleware(): array
    {
        return [
            new Middleware('throttle:120,1', except: ['download']),
            new Middleware('throttle:20,1', only: ['download']),
        ];
    }

    /** Kata kunci pencarian: selalu string (SEC-49), maks. 100 karakter, wildcard LIKE di-escape (SEC-47). */
    private static function searchTerm(): string
    {
        return mb_substr(trim(self::queryText('cari')), 0, 100);
    }

    /** Parameter URL sebagai teks; `?x[]=…` (array) diperlakukan kosong, bukan error 500 (SEC-49). */
    private static function queryText(string $key): string
    {
        $value = request()->query($key);

        return is_string($value) ? $value : '';
    }

    public function home(): View
    {
        return view('site.home', [
            'slides' => Slide::active()->get(),
            'announcements' => Announcement::visible()->limit(4)->get(),
            'events' => Event::published()->upcoming()->limit(4)->get(),
            'posts' => Post::published()->with('category')->latest('published_at')->limit(4)->get(),
            'achievements' => Achievement::published()->latest('achieved_on')->limit(3)->get(),
            'activities' => Extracurricular::published()->limit(3)->get(),
            'extracurriculars' => Extracurricular::published()->get(['name']),
            'albums' => Album::published()->latest('taken_on')->latest()->limit(3)->get(),
            'spmb' => SpmbInfo::active(),
            'upcomingSpmbYear' => AcademicYear::active()?->nextName(),
        ]);
    }

    public function profile(): View
    {
        return view('site.profile', [
            'pages' => Page::published()->where('show_in_menu', true)->orderBy('sort')->get(),
        ]);
    }

    public function staff(): View
    {
        return view('site.staff', [
            'groups' => Staff::public()->get()->groupBy('group'),
        ]);
    }

    public function posts(?Category $category = null): View
    {
        return view('site.posts', [
            'term' => self::searchTerm(),
            'category' => $category,
            'categories' => Category::orderBy('sort')->whereHas('posts', fn ($q) => $q->published())->get(),
            'posts' => Post::published()
                ->with('category')
                ->when($category, fn ($q) => $q->where('category_id', $category->id))
                ->when(self::searchTerm(), fn ($q, string $term) => $q->where('title', 'like', '%'.addcslashes($term, '%_\\').'%'))
                ->latest('published_at')
                ->paginate(9)
                ->withQueryString(),
        ]);
    }

    public function post(Post $post): View
    {
        abort_unless($post->is_published && $post->published_at?->isPast(), 404);

        return view('site.post', [
            'post' => $post->load('category'),
            'related' => Post::published()
                ->whereKeyNot($post->id)
                ->when($post->category_id, fn ($q) => $q->where('category_id', $post->category_id))
                ->latest('published_at')
                ->limit(3)
                ->get(),
        ]);
    }

    public function events(): View
    {
        return view('site.events', [
            'upcoming' => Event::published()->upcoming()->get(),
            'past' => Event::published()->where('starts_at', '<', now()->startOfDay())
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '<', now()))
                ->latest('starts_at')->limit(10)->get(),
        ]);
    }

    public function event(Event $event): View
    {
        abort_unless($event->is_published, 404);

        return view('site.event', ['event' => $event]);
    }

    public function announcements(): View
    {
        return view('site.announcements', [
            'announcements' => Announcement::visible()->paginate(15),
        ]);
    }

    public function albums(): View
    {
        return view('site.albums', [
            'albums' => Album::published()->latest('taken_on')->latest()->paginate(12),
        ]);
    }

    public function album(Album $album): View
    {
        abort_unless($album->is_published, 404);

        return view('site.album', ['album' => $album]);
    }

    public function achievements(): View
    {
        $level = self::queryText('tingkat');
        $level = array_key_exists($level, Achievement::LEVELS) ? $level : '';

        return view('site.achievements', [
            'level' => $level,
            'achievements' => Achievement::published()
                ->when($level, fn ($q, string $level) => $q->where('level', $level))
                ->latest('achieved_on')
                ->paginate(12)
                ->withQueryString(),
        ]);
    }

    public function extracurriculars(): View
    {
        return view('site.extracurriculars', [
            'activities' => Extracurricular::published()->get(),
        ]);
    }

    public function documents(): View
    {
        return view('site.documents', [
            'groups' => Document::published()->orderBy('title')->get()->groupBy('category'),
        ]);
    }

    /** Unduh lewat aplikasi agar nama file rapi, selalu sebagai lampiran (bukan dibuka di tab), dan terhitung. */
    public function download(Document $document): StreamedResponse
    {
        abort_unless($document->is_published && $document->safeExtension() && Storage::disk('public')->exists($document->file), 404);

        // Dihitung sekali per IP per dokumen per hari, supaya angka tidak bisa digelembungkan (SEC-47).
        // Tanpa ubah updated_at.
        if (Cache::add('unduh:'.$document->id.':'.sha1((string) request()->ip()), true, now()->endOfDay())) {
            Document::whereKey($document->id)->toBase()->increment('download_count');
        }

        return Storage::disk('public')->download($document->file, $document->downloadName(), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store', // SEC-51
        ]);
    }

    /** Info SPMB dikelola di web SPMB madrasah (aplikasi terpisah), jadi diarahkan ke sana. */
    public function spmb(): RedirectResponse
    {
        return redirect()->away(config('services.psb.url'));
    }

    public function contact(): View
    {
        return view('site.contact');
    }

    public function page(Page $page): View
    {
        abort_unless($page->is_published, 404);

        return view('site.page', ['page' => $page]);
    }
}
