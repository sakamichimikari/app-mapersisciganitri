@props(['slides'])

{{--
  Carousel foto beranda (docs 03 §5). Aksesibel: bisa dijeda, tombol sebelum/berikut,
  berhenti saat disentuh/difokus, dan tidak berputar sendiri bila pengguna memilih
  "kurangi gerakan" di perangkatnya.
--}}
<div x-data="{
        active: 0,
        total: {{ $slides->count() }},
        playing: ! window.matchMedia('(prefers-reduced-motion: reduce)').matches && {{ $slides->count() }} > 1,
        timer: null,
        go(i) { this.active = (i + this.total) % this.total },
        start() { this.stop(); if (this.playing) this.timer = setInterval(() => this.go(this.active + 1), 6000) },
        stop() { clearInterval(this.timer) },
        toggle() { this.playing = ! this.playing; this.playing ? this.start() : this.stop() },
     }"
     x-init="start()"
     @mouseenter="stop()" @mouseleave="start()" @focusin="stop()" @focusout="start()"
     class="relative"
     role="region" aria-roledescription="carousel" aria-label="Foto kegiatan madrasah">

    <div class="relative aspect-[4/3] overflow-hidden rounded-lg bg-garis-muda shadow-[0_2px_0_var(--color-garis-muda),0_12px_32px_-12px_rgb(31_42_68/0.35)] sm:aspect-video">
        @foreach ($slides as $i => $slide)
            <figure x-show="active === {{ $i }}"
                    x-transition:enter="transition-opacity duration-500" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    @if ($i > 0) x-cloak @endif
                    class="absolute inset-0"
                    role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} dari {{ $slides->count() }}">
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($slide->image) }}"
                     alt="{{ $slide->image_alt ?: '' }}"
                     class="size-full object-contain"
                     @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif>
                @if ($slide->title || $slide->subtitle || $slide->cta_label)
                    <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-tinta/85 to-transparent p-5 pt-16 text-white">
                        @if ($slide->title)<p class="text-xl font-semibold leading-snug">{{ $slide->title }}</p>@endif
                        @if ($slide->subtitle)<p class="mt-1 text-white/85">{{ $slide->subtitle }}</p>@endif
                        {{-- Sanitasi saat render juga: baris lama bisa berisi skema berbahaya (SEC-02). --}}
                        @if ($slide->cta_label && \App\Support\SafeUrl::sanitize($slide->cta_url))
                            <a href="{{ \App\Support\SafeUrl::sanitize($slide->cta_url) }}" class="mt-3 inline-flex min-h-11 items-center rounded-md bg-white px-4 font-semibold text-tinta hover:bg-kertas">{{ $slide->cta_label }}</a>
                        @endif
                    </figcaption>
                @endif
            </figure>
        @endforeach
    </div>

    @if ($slides->count() > 1)
        <div class="mt-3 flex items-center justify-between gap-3">
            <div class="flex gap-1.5">
                @foreach ($slides as $i => $slide)
                    <button type="button" @click="go({{ $i }})"
                            class="h-2.5 rounded-full transition-all"
                            :class="active === {{ $i }} ? 'w-6 bg-merah' : 'w-2.5 bg-tinta/20 hover:bg-tinta/40'"
                            :aria-current="active === {{ $i }}"
                            aria-label="Foto {{ $i + 1 }}"></button>
                @endforeach
            </div>
            <div class="flex gap-1">
                <button type="button" @click="go(active - 1)" class="inline-flex size-11 items-center justify-center rounded-md hover:bg-garis-muda/60" aria-label="Foto sebelumnya">
                    <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 0 1-.02 1.06L8.832 10l3.938 3.71a.75.75 0 1 1-1.04 1.08l-4.5-4.25a.75.75 0 0 1 0-1.08l4.5-4.25a.75.75 0 0 1 1.06.02Z" clip-rule="evenodd"/></svg>
                </button>
                <button type="button" @click="toggle()" class="inline-flex size-11 items-center justify-center rounded-md hover:bg-garis-muda/60" :aria-label="playing ? 'Hentikan pergantian foto' : 'Putar pergantian foto'">
                    <svg x-show="playing" class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.75 3a.75.75 0 0 0-.75.75v12.5c0 .414.336.75.75.75h1.5a.75.75 0 0 0 .75-.75V3.75A.75.75 0 0 0 7.25 3h-1.5ZM12.75 3a.75.75 0 0 0-.75.75v12.5c0 .414.336.75.75.75h1.5a.75.75 0 0 0 .75-.75V3.75a.75.75 0 0 0-.75-.75h-1.5Z"/></svg>
                    <svg x-show="! playing" x-cloak class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.3 2.84A1.5 1.5 0 0 0 4 4.11v11.78a1.5 1.5 0 0 0 2.3 1.27l9.344-5.891a1.5 1.5 0 0 0 0-2.538L6.3 2.841Z"/></svg>
                </button>
                <button type="button" @click="go(active + 1)" class="inline-flex size-11 items-center justify-center rounded-md hover:bg-garis-muda/60" aria-label="Foto berikutnya">
                    <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd"/></svg>
                </button>
            </div>
        </div>
    @endif
</div>
