<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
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
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Halaman website publik (docs 03 §1). Profil sekolah dibagikan ke semua view oleh SiteComposer. */
class SiteController extends Controller
{
    public function home(): View
    {
        return view('site.home', [
            'slides' => Slide::active()->get(),
            'announcements' => Announcement::visible()->limit(4)->get(),
            'events' => Event::published()->upcoming()->limit(4)->get(),
            'posts' => Post::published()->with('category')->latest('published_at')->limit(4)->get(),
            'spmb' => SpmbInfo::active(),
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
            'category' => $category,
            'categories' => Category::orderBy('sort')->whereHas('posts', fn ($q) => $q->published())->get(),
            'posts' => Post::published()
                ->with('category')
                ->when($category, fn ($q) => $q->where('category_id', $category->id))
                ->when(request('cari'), fn ($q, string $term) => $q->where('title', 'like', '%'.$term.'%'))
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
        return view('site.achievements', [
            'achievements' => Achievement::published()
                ->when(array_key_exists((string) request('tingkat'), Achievement::LEVELS), fn ($q) => $q->where('level', request('tingkat')))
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
        abort_unless($document->is_published && Storage::disk('public')->exists($document->file), 404);

        Document::whereKey($document->id)->toBase()->increment('download_count'); // tanpa ubah updated_at

        return Storage::disk('public')->download($document->file, $document->downloadName(), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function spmb(): View
    {
        return view('site.spmb', ['spmb' => SpmbInfo::active()]);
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
