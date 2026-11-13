<x-site.layout title="Galeri Kegiatan" :description="'Dokumentasi foto kegiatan '.$school->name.'.'">
    <x-site.page-heading title="Galeri Kegiatan" :intro="'Dokumentasi kegiatan peserta didik dan warga '.$school->name.'.'" />

    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
        @if ($albums->isEmpty())
            <p class="text-tinta-pudar">Belum ada dokumentasi kegiatan yang dipublikasikan.</p>
        @else
            <ul class="grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($albums as $album)
                    <li>
                        <a href="{{ route('galeri.show', $album) }}" class="group block">
                            @if ($album->cover())
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($album->cover()) }}" alt="" loading="lazy" decoding="async"
                                     class="aspect-[4/3] w-full rounded-md object-cover">
                            @else
                                <div class="flex aspect-[4/3] w-full items-center justify-center rounded-md border border-garis-muda bg-kertas" aria-hidden="true">
                                    <x-site.logo class="size-12 opacity-80" />
                                </div>
                            @endif
                            <h2 class="mt-3 text-lg font-semibold leading-snug group-hover:text-merah">{{ $album->title }}</h2>
                            <p class="text-sm text-tinta-pudar">
                                @if ($album->taken_on){{ $album->taken_on->translatedFormat('j F Y') }}, @endif{{ $album->photoCount() }} foto
                            </p>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-12">{{ $albums->links() }}</div>
        @endif
    </div>
</x-site.layout>
