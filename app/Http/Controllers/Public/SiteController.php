<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\Slide;
use App\Models\SpmbInfo;
use App\Models\Staff;
use Illuminate\Contracts\View\View;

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
