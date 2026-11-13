<x-site.layout :title="$post->title" :description="$post->excerpt" type="article"
               :image="$post->cover_image ? \Illuminate\Support\Facades\Storage::disk('public')->url($post->cover_image) : null">
    <article>
        <header class="mx-auto max-w-3xl px-4 pt-10 sm:px-6 sm:pt-14">
            <a href="{{ route('berita.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-garis hover:text-merah">
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 0 1-.02 1.06L8.832 10l3.938 3.71a.75.75 0 1 1-1.04 1.08l-4.5-4.25a.75.75 0 0 1 0-1.08l4.5-4.25a.75.75 0 0 1 1.06.02Z" clip-rule="evenodd"/></svg>
                Kembali ke Berita
            </a>
            <h1 class="mt-4 text-3xl font-bold leading-tight tracking-tight text-balance sm:text-4xl">{{ $post->title }}</h1>
            <p class="mt-4 text-tinta-pudar">
                <time datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->translatedFormat('l, j F Y') }}</time>
                @if ($post->category)
                    , <a href="{{ route('berita.kategori', $post->category) }}" class="text-garis hover:text-merah">{{ $post->category->name }}</a>
                @endif
            </p>
        </header>

        @if ($post->cover_image)
            <figure class="mx-auto mt-8 max-w-4xl px-4 sm:px-6">
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($post->cover_image) }}" alt="{{ $post->cover_alt ?: '' }}"
                     class="aspect-video w-full rounded-lg object-cover" fetchpriority="high">
                @if ($post->cover_alt)
                    <figcaption class="mt-2 text-sm text-tinta-pudar">{{ $post->cover_alt }}</figcaption>
                @endif
            </figure>
        @endif

        <div class="isi-artikel mx-auto mt-10 max-w-3xl px-4 sm:px-6">
            {!! $post->body !!}
        </div>

        <div class="mx-auto mt-10 max-w-3xl px-4 sm:px-6">
            <a href="https://wa.me/?text={{ urlencode($post->title.' '.route('berita.show', $post)) }}" target="_blank" rel="noopener"
               class="inline-flex min-h-11 items-center gap-2 rounded-md border-2 border-tinta/15 px-4 font-medium hover:border-tinta/40">
                Bagikan melalui WhatsApp
            </a>
        </div>
    </article>

    @if ($related->isNotEmpty())
        <aside class="mx-auto mt-16 max-w-3xl border-t border-garis-muda px-4 pt-10 sm:px-6">
            <h2 class="text-xl font-semibold">Berita Lainnya</h2>
            <ul class="mt-4 divide-y divide-garis-muda">
                @foreach ($related as $item)
                    <li class="py-3">
                        <a href="{{ route('berita.show', $item) }}" class="group block">
                            <span class="block text-sm text-tinta-pudar">{{ $item->published_at->translatedFormat('j F Y') }}</span>
                            <span class="font-semibold group-hover:text-merah">{{ $item->title }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </aside>
    @endif
</x-site.layout>
