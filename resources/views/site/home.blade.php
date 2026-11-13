<x-site.layout :description="$school->headmaster_greeting ? \Illuminate\Support\Str::limit(strip_tags($school->headmaster_greeting), 150) : null">
    {{-- Hero formal: nama sekolah, visi, tombol utama, dan informasi kontak / foto kegiatan. --}}
    <section class="border-b border-garis-muda bg-white">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1.15fr_1fr] md:items-center md:py-16">
            <div>
                <p class="font-medium text-merah">Sekolah Dasar Negeri di {{ $school->city ?: 'Kota Bandung' }}</p>
                <h1 class="mt-3 text-4xl font-bold leading-tight tracking-tight text-balance sm:text-5xl">
                    {{ $school->name }}
                </h1>
                @if ($school->vision)
                    <p class="mt-5 max-w-xl text-lg leading-relaxed text-tinta-pudar">{{ $school->vision }}</p>
                @endif

                <div class="mt-8 flex flex-wrap gap-3">
                    @if ($spmb)
                        <a href="{{ route('spmb') }}" class="inline-flex min-h-12 items-center rounded-md bg-merah px-5 font-semibold text-white hover:bg-merah-tua">
                            Informasi SPMB {{ $spmb->academic_year }}
                        </a>
                    @endif
                    <a href="{{ route('profil') }}" class="inline-flex min-h-12 items-center rounded-md border border-tinta/25 bg-white px-5 font-semibold hover:bg-kertas">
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

            @if ($slides->isNotEmpty())
                <x-site.carousel :slides="$slides" />
            @else
                <aside class="w-full rounded-lg border border-garis-muda bg-kertas p-6 md:justify-self-end md:max-w-md">
                    <h2 class="text-lg font-semibold">Informasi Kontak</h2>
                    <dl class="mt-4 space-y-4">
                        @if ($school->fullAddress())
                            <div>
                                <dt class="text-sm text-tinta-pudar">Alamat</dt>
                                <dd class="mt-0.5 leading-snug">{{ $school->fullAddress() }}</dd>
                            </div>
                        @endif
                        @if ($school->school_hours)
                            <div>
                                <dt class="text-sm text-tinta-pudar">Jam Layanan Tata Usaha</dt>
                                <dd class="mt-0.5">{{ $school->school_hours }}</dd>
                            </div>
                        @endif
                        @if ($school->phone)
                            <div>
                                <dt class="text-sm text-tinta-pudar">Telepon</dt>
                                <dd class="mt-0.5"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $school->phone) }}" class="font-medium hover:text-merah">{{ $school->phone }}</a></dd>
                            </div>
                        @endif
                        @if ($school->email)
                            <div>
                                <dt class="text-sm text-tinta-pudar">Email</dt>
                                <dd class="mt-0.5 break-all"><a href="mailto:{{ $school->email }}" class="font-medium hover:text-merah">{{ $school->email }}</a></dd>
                            </div>
                        @endif
                    </dl>
                    @if ($school->mapUrl())
                        <a href="{{ $school->mapUrl() }}" target="_blank" rel="noopener" class="mt-5 inline-block font-medium text-garis underline underline-offset-4 hover:text-merah">Lihat Lokasi di Peta</a>
                    @endif
                </aside>
            @endif
        </div>
    </section>

    {{-- Data singkat sekolah. --}}
    @if ($school->students_count || $school->teachers_count || $school->classes_count)
        <section class="border-b border-garis-muda bg-tinta text-white">
            <dl class="mx-auto grid max-w-6xl grid-cols-3 divide-x divide-white/15 px-4 py-6 text-center sm:px-6">
                @foreach ([['students_count', 'Peserta Didik'], ['teachers_count', 'Pendidik'], ['classes_count', 'Rombongan Belajar']] as [$field, $label])
                    <div class="px-2">
                        <dd class="text-2xl font-semibold tabular-nums sm:text-3xl">{{ $school->{$field} ? number_format($school->{$field}, 0, ',', '.') : '-' }}</dd>
                        <dt class="mt-1 text-sm text-white/75">{{ $label }}</dt>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    {{-- Pengumuman + agenda. --}}
    <section class="mx-auto grid max-w-6xl gap-12 px-4 py-14 sm:px-6 md:grid-cols-2">
        <div>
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

        <div>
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
    </section>

    {{-- Berita terbaru. --}}
    @if ($posts->isNotEmpty())
        <section class="border-y border-garis-muda bg-white">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
                <div class="flex items-baseline justify-between gap-4 border-b-2 border-merah pb-2">
                    <h2 class="text-2xl font-semibold">Berita Terbaru</h2>
                    <a href="{{ route('berita.index') }}" class="text-sm font-medium text-garis hover:text-merah">Lihat semua</a>
                </div>

                <ul class="mt-8 grid gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($posts as $post)
                        <li>
                            <a href="{{ route('berita.show', $post) }}" class="group block">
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

    {{-- Sambutan kepala sekolah. --}}
    @if ($school->headmaster_greeting)
        <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <div class="border-b-2 border-merah pb-2">
                <h2 class="text-2xl font-semibold">Sambutan Kepala Sekolah</h2>
            </div>
            <div class="mt-8 grid gap-8 md:grid-cols-[12rem_1fr] md:gap-12">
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
        </section>
    @endif
</x-site.layout>
