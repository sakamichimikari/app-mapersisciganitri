<x-site.layout :description="$school->headmaster_greeting ? \Illuminate\Support\Str::limit(strip_tags($school->headmaster_greeting), 150) : null">
    @if ($slides->isNotEmpty())
        <section class="site-home-slides">
            <div class="mx-auto max-w-6xl px-4 pt-8 sm:px-6 sm:pt-10">
                <x-site.carousel :slides="$slides" />
            </div>
        </section>
    @endif

    {{-- Hero formal: nama sekolah, visi, dan tombol utama. --}}
    <section class="site-home-hero border-b border-garis-muda">
        <div @class([
            'mx-auto max-w-6xl px-4 py-12 sm:px-6 md:py-16',
            'grid gap-10 md:grid-cols-[1.15fr_1fr] md:items-center' => $slides->isEmpty(),
        ])>
            <div @class(['max-w-3xl' => $slides->isNotEmpty()])>
                <p class="site-eyebrow">Sekolah Dasar Negeri di {{ $school->city ?: 'Kota Bandung' }}</p>
                <h1 class="site-display mt-3 text-4xl font-bold leading-tight text-balance sm:text-5xl">
                    {{ $school->name }}
                </h1>
                @if ($school->vision)
                    <p class="mt-5 max-w-xl text-lg leading-relaxed text-tinta-pudar">{{ $school->vision }}</p>
                @endif

                <div class="mt-8 flex flex-wrap gap-3">
                    @if ($spmb)
                        <a href="{{ route('spmb') }}" class="site-primary-button inline-flex min-h-12 items-center rounded-md bg-merah px-5 font-semibold text-white hover:bg-merah-tua">
                            Informasi SPMB {{ $spmb->academic_year }}
                        </a>
                    @elseif ($upcomingSpmbYear)
                        <p class="inline-flex min-h-12 items-center rounded-md border border-garis-muda bg-kertas px-4 font-medium text-tinta-pudar">
                            SPMB Tahun Ajaran {{ $upcomingSpmbYear }} belum dibuka.
                        </p>
                    @else
                        <p class="inline-flex min-h-12 items-center rounded-md border border-garis-muda bg-kertas px-4 font-medium text-tinta-pudar">
                            Informasi SPMB tahun ajaran berikutnya belum dibuka.
                        </p>
                    @endif
                    <a href="{{ route('profil') }}" class="inline-flex min-h-12 items-center rounded-md border border-tinta/25 bg-white px-5 font-semibold hover:border-garis hover:bg-white hover:text-garis">
                        Profil Sekolah
                    </a>
                </div>

                @if ($school->npsn || $school->accreditation)
                    <dl class="mt-8 flex flex-wrap gap-x-10 gap-y-3 text-sm">
                        @if ($school->npsn)
                            <div><dt class="text-tinta-pudar">NPSN</dt><dd class="mt-0.5 text-base font-semibold">{{ $school->npsn }}</dd></div>
                        @endif
                        @if ($school->accreditation)
                            <div><dt class="text-tinta-pudar">Akreditasi</dt><dd class="mt-0.5 text-base font-semibold">{{ $school->accreditation }}</dd></div>
                        @endif
                        @if ($school->status)
                            <div><dt class="text-tinta-pudar">Status</dt><dd class="mt-0.5 text-base font-semibold">{{ $school->status }}</dd></div>
                        @endif
                    </dl>
                @endif
            </div>

            @if ($slides->isEmpty())
                <aside class="site-panel w-full p-6 md:justify-self-end md:max-w-md">
                    <div class="flex items-center gap-4">
                        <x-site.logo class="size-16 shrink-0 rounded-full border border-garis-muda bg-white p-2" />
                        <div>
                            <p class="site-eyebrow">Profil Sekolah</p>
                            <h2 class="site-display mt-1 text-2xl font-semibold leading-tight">{{ $school->short_name ?: $school->name }}</h2>
                            <p class="mt-1 text-sm text-tinta-pudar">{{ $school->city ?: 'Kota Bandung' }}</p>
                        </div>
                    </div>
                    <div class="mt-6 border-t border-garis-muda pt-5">
                        <p class="text-sm leading-relaxed text-tinta-pudar">Kenali lingkungan belajar, visi, dan kegiatan peserta didik di sekolah kami.</p>
                        <a href="{{ route('profil') }}" class="mt-4 inline-flex min-h-11 items-center gap-2 font-semibold text-garis hover:text-merah">
                            Tentang sekolah
                            <span aria-hidden="true">→</span>
                        </a>
                    </div>
                </aside>
            @endif
        </div>
    </section>

    {{-- Data singkat sekolah. --}}
    @if ($school->students_count || $school->teachers_count || $school->classes_count)
        <section class="site-home-stats">
            <div class="site-stats-grid mx-auto grid max-w-6xl gap-6 px-4 py-10 sm:px-6 md:grid-cols-3">
                <article class="site-stat-card">
                    <div class="site-stat-icon" aria-hidden="true">
                        <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m3.75 9 8.25-5.25L20.25 9v10.5H3.75V9Z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19.5v-6h6v6M7.5 10.5h.01M16.5 10.5h.01"/>
                        </svg>
                    </div>
                    <p class="mt-5 text-5xl font-extrabold leading-none tabular-nums text-garis">{{ $school->students_count ? number_format($school->students_count, 0, ',', '.') : '-' }}</p>
                    <h2 class="mt-3 font-sans text-lg font-bold">Peserta Didik</h2>
                    <p class="mt-2 text-sm leading-relaxed text-tinta-pudar">Murid yang belajar di SDN 110 Pasirkaliki.</p>
                </article>

                <article class="site-stat-card">
                    <div class="site-stat-icon" aria-hidden="true">
                        <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 20a7.5 7.5 0 0 1 15 0M18 5.25h3m-1.5-1.5v3"/>
                        </svg>
                    </div>
                    <p class="mt-5 text-5xl font-extrabold leading-none tabular-nums text-garis">{{ $school->teachers_count ? number_format($school->teachers_count, 0, ',', '.') : '-' }}</p>
                    <h2 class="mt-3 font-sans text-lg font-bold">Pendidik dan Tenaga Kependidikan</h2>
                    <p class="mt-2 text-sm leading-relaxed text-tinta-pudar">Guru dan tenaga kependidikan yang mendukung kegiatan belajar.</p>
                </article>

                <article class="site-stat-card">
                    <div class="site-stat-icon" aria-hidden="true">
                        <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 5.25h16v13.5H4zM8 9h8M8 12.5h3m2 0h3m-8 3.25h3m2 0h3"/>
                        </svg>
                    </div>
                    <p class="mt-5 text-5xl font-extrabold leading-none tabular-nums text-garis">{{ $school->classes_count ? number_format($school->classes_count, 0, ',', '.') : '-' }}</p>
                    <h2 class="mt-3 font-sans text-lg font-bold">Rombongan Belajar</h2>
                    <p class="mt-2 text-sm leading-relaxed text-tinta-pudar">Kelompok belajar yang tersedia di sekolah.</p>
                </article>
            </div>
        </section>
    @endif

    {{-- Kegiatan dan prestasi menjadi sorotan khas kehidupan sekolah. --}}
    @if ($activities->isNotEmpty() || $achievements->isNotEmpty())
        <section class="site-home-feature">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="site-eyebrow">Kehidupan Sekolah</p>
                        <h2 class="mt-2 text-3xl font-semibold">Kegiatan dan Prestasi</h2>
                    </div>
                    <a href="{{ route('prestasi.index') }}" class="font-semibold text-garis hover:text-merah">Lihat prestasi sekolah <span aria-hidden="true">→</span></a>
                </div>

                <div class="mt-8 grid gap-8 md:grid-cols-2">
                    @if ($activities->isNotEmpty())
                        <section>
                            <h3 class="text-xl font-semibold">Kegiatan Peserta Didik</h3>
                            <ul class="mt-4 space-y-3">
                                @foreach ($activities as $activity)
                                    <li class="site-home-feature-item">
                                        <h4 class="font-semibold">{{ $activity->name }}</h4>
                                        @if ($activity->schedule)
                                            <p class="mt-1 text-sm text-tinta-pudar">{{ $activity->schedule }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            <a href="{{ route('ekskul.index') }}" class="mt-4 inline-flex min-h-11 items-center font-semibold text-garis hover:text-merah">
                                Semua kegiatan <span class="ml-2" aria-hidden="true">→</span>
                            </a>
                        </section>
                    @endif

                    @if ($achievements->isNotEmpty())
                        <section>
                            <h3 class="text-xl font-semibold">Prestasi Terbaru</h3>
                            <ul class="mt-4 space-y-3">
                                @foreach ($achievements as $achievement)
                                    <li class="site-home-feature-item">
                                        <p class="text-sm font-medium text-garis">{{ $achievement->levelLabel() }} · {{ $achievement->achieved_on->locale('id')->translatedFormat('j F Y') }}</p>
                                        <h4 class="mt-1 font-semibold">{{ $achievement->title }}</h4>
                                        @if ($achievement->achiever)
                                            <p class="mt-1 text-sm text-tinta-pudar">{{ $achievement->achiever }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- Pengumuman + agenda. --}}
    <section class="site-home-overview">
        <div class="mx-auto grid max-w-6xl gap-6 px-4 py-14 sm:px-6 md:grid-cols-2">
            <div class="site-panel p-5 sm:p-6">
                <div class="flex items-baseline justify-between gap-4 border-b-2 border-merah pb-2">
                    <h2 class="text-2xl font-semibold">Pengumuman</h2>
                    <a href="{{ route('pengumuman.index') }}" class="text-sm font-medium text-garis hover:text-merah">Lihat semua</a>
                </div>
                @forelse ($announcements as $announcement)
                    <article class="border-b border-garis-muda py-4">
                        <p class="text-sm text-tinta-pudar">
                            {{ $announcement->published_at->translatedFormat('j F Y') }}
                            @if ($announcement->is_important)
                                <span class="ml-2 rounded bg-stabilo-muda px-2 py-0.5 text-xs font-semibold text-tinta">Penting</span>
                            @endif
                        </p>
                        <h3 class="mt-1 font-semibold leading-snug">{{ $announcement->title }}</h3>
                        @if ($announcement->body)
                            <p class="mt-1 line-clamp-2 text-tinta-pudar">{{ $announcement->body }}</p>
                        @endif
                    </article>
                @empty
                    <p class="py-4 text-tinta-pudar">Belum ada pengumuman.</p>
                @endforelse
            </div>

            <div class="site-panel p-5 sm:p-6">
                <div class="flex items-baseline justify-between gap-4 border-b-2 border-merah pb-2">
                    <h2 class="text-2xl font-semibold">Agenda Sekolah</h2>
                    <a href="{{ route('agenda.index') }}" class="text-sm font-medium text-garis hover:text-merah">Lihat semua</a>
                </div>
                <ul>
                    @forelse ($events as $event)
                        <li class="border-b border-garis-muda py-4">
                            <a href="{{ route('agenda.show', $event) }}" class="group flex gap-4">
                                <x-site.date-block :date="$event->starts_at" />
                                <span>
                                    <span class="block font-semibold leading-snug group-hover:text-merah">{{ $event->title }}</span>
                                    <span class="mt-0.5 block text-sm text-tinta-pudar">
                                        {{ $event->is_all_day ? $event->starts_at->translatedFormat('l') : $event->starts_at->translatedFormat('l, H.i').' WIB' }}{{ $event->location ? ", {$event->location}" : '' }}
                                    </span>
                                </span>
                            </a>
                        </li>
                    @empty
                        <li class="py-4 text-tinta-pudar">Belum ada agenda terjadwal.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </section>

    {{-- Berita terbaru. --}}
    @if ($posts->isNotEmpty())
        <section class="border-y border-garis-muda bg-white">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
                <div class="flex items-baseline justify-between gap-4 border-b-2 border-merah pb-2">
                    <h2 class="text-2xl font-semibold">Berita Terbaru</h2>
                    <a href="{{ route('berita.index') }}" class="text-sm font-medium text-garis hover:text-merah">Lihat semua</a>
                </div>

                <ul class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($posts as $post)
                        <li>
                            <a href="{{ route('berita.show', $post) }}" class="site-news-card group">
                                <x-site.post-image :post="$post" sizes="(min-width: 1024px) 25vw, (min-width: 640px) 50vw, 100vw" />
                                <p class="mt-3 text-sm text-tinta-pudar">{{ $post->published_at->translatedFormat('j F Y') }}</p>
                                <h3 class="mt-1 font-semibold leading-snug group-hover:text-merah">{{ $post->title }}</h3>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <section class="site-home-gallery">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="site-eyebrow">Dokumentasi</p>
                    <h2 class="mt-2 text-3xl font-semibold">Cerita dalam Foto</h2>
                </div>
                <a href="{{ route('galeri.index') }}" class="hidden font-semibold underline decoration-white/40 underline-offset-4 hover:decoration-white sm:inline">
                    Buka galeri <span aria-hidden="true">→</span>
                </a>
            </div>
            @if ($albums->isNotEmpty())
                <ul class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($albums as $album)
                        <li>
                            <a href="{{ route('galeri.show', $album) }}" class="group block">
                                @if ($album->cover())
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($album->cover()) }}" alt="" loading="lazy"
                                         class="aspect-[4/3] w-full rounded-md border border-white/15 object-cover transition-opacity group-hover:opacity-90">
                                @else
                                    <div class="flex aspect-[4/3] w-full items-center justify-center rounded-md border border-white/15 bg-white/10">
                                        <x-site.logo class="size-12" />
                                    </div>
                                @endif
                                <h3 class="mt-3 text-lg font-semibold group-hover:underline">{{ $album->title }}</h3>
                                <p class="mt-1 text-sm text-white/75">
                                    @if ($album->taken_on){{ $album->taken_on->locale('id')->translatedFormat('j F Y') }}, @endif{{ $album->photoCount() }} foto
                                </p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="mt-6 border-t border-white/15 pt-5">
                    <p class="max-w-2xl text-white/75">Dokumentasi kegiatan sekolah akan ditampilkan di sini setelah foto diterbitkan.</p>
                    <a href="{{ route('galeri.index') }}" class="mt-3 inline-flex min-h-11 items-center font-semibold underline decoration-white/40 underline-offset-4 hover:decoration-white">
                        Kunjungi galeri <span class="ml-2" aria-hidden="true">→</span>
                    </a>
                </div>
            @endif
        </div>
    </section>

    {{-- Sambutan kepala sekolah. --}}
    @if ($school->headmaster_greeting)
        <section class="site-greeting">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
                <div class="border-b-2 border-merah pb-2">
                    <h2 class="text-2xl font-semibold">Sambutan Kepala Sekolah</h2>
                </div>
                <div class="site-panel mt-8 grid gap-8 p-5 sm:p-8 md:grid-cols-[12rem_1fr] md:gap-12">
                    <div>
                        @if ($school->headmaster_photo)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($school->headmaster_photo) }}" alt="Foto {{ $school->headmaster_name ?: 'kepala sekolah' }}"
                                 class="aspect-[3/4] w-40 rounded-md object-cover md:w-full" loading="lazy">
                        @else
                            <div class="flex aspect-[3/4] w-32 items-center justify-center rounded-md border border-garis-muda bg-white text-tinta/25 md:w-40" aria-hidden="true">
                                <svg class="size-14" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 1 1 9 0 4.5 4.5 0 0 1-9 0ZM3.751 20.105a8.25 8.25 0 0 1 16.498 0 .75.75 0 0 1-.437.695A18.683 18.683 0 0 1 12 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 0 1-.437-.695Z" clip-rule="evenodd"/></svg>
                            </div>
                        @endif
                        @if ($school->headmaster_name)
                            <p class="mt-3 font-semibold">{{ $school->headmaster_name }}</p>
                        @endif
                        <p class="text-sm text-tinta-pudar">Kepala Sekolah</p>
                    </div>
                    <div class="max-w-2xl space-y-4 text-[1.0625rem] leading-[1.75]">
                        @foreach (preg_split('/\R{2,}/', trim($school->headmaster_greeting)) as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    <section class="site-home-location">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-14 sm:px-6 md:grid-cols-[1fr_auto] md:items-center">
            <div>
                <p class="site-eyebrow">Kunjungi Kami</p>
                <h2 class="mt-2 text-3xl font-semibold">Lokasi dan Layanan Sekolah</h2>
                @if ($school->fullAddress())
                    <p class="mt-3 max-w-2xl leading-relaxed text-tinta-pudar">{{ $school->fullAddress() }}</p>
                @endif
                <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-tinta-pudar">
                    @if ($school->school_hours)
                        <p><span class="font-semibold text-tinta">Jam layanan:</span> {{ $school->school_hours }}</p>
                    @endif
                    @if ($school->phone)
                        <p><span class="font-semibold text-tinta">Telepon:</span> <a href="tel:{{ preg_replace('/[^0-9+]/', '', $school->phone) }}" class="hover:text-merah">{{ $school->phone }}</a></p>
                    @endif
                </div>
            </div>
            <div class="flex flex-wrap gap-3">
                @if ($school->mapUrl())
                    <a href="{{ $school->mapUrl() }}" target="_blank" rel="noopener" class="site-primary-button inline-flex min-h-12 items-center rounded-md bg-merah px-5 font-semibold text-white hover:bg-merah-tua">
                        Petunjuk Arah
                    </a>
                @endif
                <a href="{{ route('kontak') }}" class="inline-flex min-h-12 items-center rounded-md border border-tinta/25 bg-white px-5 font-semibold hover:border-garis hover:text-garis">
                    Hubungi Sekolah
                </a>
            </div>
        </div>
    </section>
</x-site.layout>
