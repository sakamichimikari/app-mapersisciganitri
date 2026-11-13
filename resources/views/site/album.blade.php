<x-site.layout :title="$album->title" :description="$album->description ?: 'Dokumentasi kegiatan '.$school->name.'.'">
    <x-site.page-heading :title="$album->title" :intro="$album->description" :back="['url' => route('galeri.index'), 'label' => 'Kembali ke Galeri']">
        <p class="mt-3 text-tinta-pudar">
            @if ($album->taken_on){{ $album->taken_on->translatedFormat('l, j F Y') }}, @endif{{ $album->photoCount() }} foto
        </p>
    </x-site.page-heading>

    @php $photos = collect($album->photos ?? [])->map(fn ($path) => \Illuminate\Support\Facades\Storage::disk('public')->url($path))->values(); @endphp

    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6"
         x-data="{ photos: @js($photos), current: null,
                   show(i) { this.current = i; this.$nextTick(() => this.$refs.close.focus()) },
                   next() { this.current = (this.current + 1) % this.photos.length },
                   prev() { this.current = (this.current - 1 + this.photos.length) % this.photos.length } }"
         @keydown.escape.window="current = null"
         @keydown.arrow-right.window="current !== null && next()"
         @keydown.arrow-left.window="current !== null && prev()">
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($photos as $i => $url)
                <li>
                    <a href="{{ $url }}" @click.prevent="show({{ $i }})" class="block focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-merah">
                        <img src="{{ $url }}" alt="Foto {{ $i + 1 }} dari {{ $photos->count() }}, {{ $album->title }}" loading="lazy" decoding="async"
                             class="aspect-square w-full rounded-md object-cover">
                    </a>
                </li>
            @endforeach
        </ul>

        {{-- Penampil foto sederhana: tombol jelas, bisa ditutup dengan Esc, panah kiri/kanan untuk berpindah. --}}
        <div x-show="current !== null" x-cloak class="fixed inset-0 z-50 flex flex-col bg-tinta/95" role="dialog" aria-modal="true" aria-label="Penampil foto">
            <div class="flex items-center justify-between px-4 py-3 text-white">
                <p class="text-sm" x-text="current !== null ? `Foto ${current + 1} dari ${photos.length}` : ''"></p>
                <button type="button" x-ref="close" @click="current = null" class="rounded-md px-3 py-2 font-medium hover:bg-white/10">Tutup</button>
            </div>
            <div class="flex min-h-0 flex-1 items-center justify-center px-4 pb-4">
                <img :src="current !== null ? photos[current] : ''" alt="" class="max-h-full max-w-full rounded object-contain">
            </div>
            <div class="flex justify-center gap-3 pb-6" x-show="photos.length > 1">
                <button type="button" @click="prev()" class="rounded-md border border-white/30 px-4 py-2 font-medium text-white hover:bg-white/10">Sebelumnya</button>
                <button type="button" @click="next()" class="rounded-md border border-white/30 px-4 py-2 font-medium text-white hover:bg-white/10">Berikutnya</button>
            </div>
        </div>
    </div>
</x-site.layout>
