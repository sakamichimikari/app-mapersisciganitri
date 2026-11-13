<x-site.layout :title="$category ? 'Berita: '.$category->name : 'Berita'">
    <x-site.page-heading :title="$category ? $category->name : 'Berita Sekolah'" intro="Informasi kegiatan dan prestasi warga sekolah.">
        <div class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            @if ($categories->isNotEmpty())
                <nav aria-label="Kategori berita" class="-mx-1 flex flex-wrap gap-1">
                    <a href="{{ route('berita.index') }}" @class(['rounded-full px-3 py-1.5 text-sm', 'bg-tinta text-white' => ! $category, 'hover:bg-garis-muda/60' => $category])>Semua</a>
                    @foreach ($categories as $item)
                        <a href="{{ route('berita.kategori', $item) }}" @class(['rounded-full px-3 py-1.5 text-sm', 'bg-tinta text-white' => $category?->is($item), 'hover:bg-garis-muda/60' => ! $category?->is($item)])>{{ $item->name }}</a>
                    @endforeach
                </nav>
            @endif
            <form method="get" role="search" class="flex w-full gap-2 sm:w-72">
                <label for="cari" class="sr-only">Cari berita</label>
                <input id="cari" name="cari" type="search" value="{{ request('cari') }}" placeholder="Cari judul berita"
                       class="min-h-11 w-full rounded-md border border-tinta/20 bg-white px-3 placeholder:text-tinta-pudar/70 focus:border-garis focus:outline-none">
                <button class="min-h-11 rounded-md bg-tinta px-4 font-medium text-white hover:bg-tinta/90">Cari</button>
            </form>
        </div>
    </x-site.page-heading>

    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
        @if ($posts->isEmpty())
            <p class="text-tinta-pudar">
                @if (request('cari'))
                    Tidak ditemukan berita dengan kata kunci "{{ request('cari') }}".
                @else
                    Belum ada berita pada kategori ini.
                @endif
            </p>
        @else
            <ul class="grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)
                    <li>
                        <a href="{{ route('berita.show', $post) }}" class="group block">
                            <x-site.post-image :post="$post" sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw" />
                            <p class="mt-3 text-sm text-tinta-pudar">
                                {{ $post->published_at->translatedFormat('j F Y') }}@if ($post->category), {{ $post->category->name }}@endif
                            </p>
                            <h2 class="mt-1 text-lg font-semibold leading-snug group-hover:text-merah">{{ $post->title }}</h2>
                            @if ($post->excerpt)
                                <p class="mt-1 line-clamp-3 text-tinta-pudar">{{ $post->excerpt }}</p>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-12">{{ $posts->links() }}</div>
        @endif
    </div>
</x-site.layout>
