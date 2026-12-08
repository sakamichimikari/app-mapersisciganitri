@php
    $urlSpmb = config('services.psb.url');
    $namaPendek = $school->short_name ?: $school->name;
    $tahunSpmb = $spmb?->academic_year ?? $upcomingSpmbYear;
    $angka = array_filter([
        'Peserta Didik' => $school->students_count,
        'Pendidik & Tendik' => $school->teachers_count,
        'Rombongan Belajar' => $school->classes_count,
    ]);
    $ringkas = $angka
        ? collect($angka)->map(fn ($n) => number_format($n, 0, ',', '.'))->all()
        : ['Jenjang' => 'Madrasah Aliyah', 'Status' => $school->status ?: 'Swasta'];
    $ijazah = 'Kemenag & Kepesantrenan (PP Persis)';
    $angkaArab = ['١', '٢', '٣', '٤'];
    $program = [
        ["Tahfidz Al-Qur'an", "Target hafalan terukur dengan setoran harian dan muraja'ah bersama muhaffizh.", 'M12 6.5C10.3 5 7.8 4.5 4 4.5v13c3.8 0 6.3.5 8 2 1.7-1.5 4.2-2 8-2v-13c-3.8 0-6.3.5-8 2Zm0 0v13'],
        ['Kepesantrenan', 'Pembinaan akhlak, ibadah, dan kajian kitab dalam lingkungan pesantren Persatuan Islam.', 'M4 21V11l8-6 8 6v10M9 21v-5a3 3 0 0 1 6 0v5M12 2v3'],
        ['Bahasa Arab & Inggris', 'Pembiasaan percakapan harian dan pembekalan untuk studi lanjut.', 'M4 5h8M8 3v2m2 0c-.8 3.5-3 6.5-6 8m2.5-4c1 1.8 2.6 3.3 4.5 4M13 21l4-9 4 9m-6.8-3h5.6'],
        ['Dakwah & Kepemimpinan', 'Latihan khitobah, organisasi santri, dan pengabdian masyarakat.', 'M12 3a3 3 0 0 0-3 3v5a3 3 0 0 0 6 0V6a3 3 0 0 0-3-3Zm-7 8a7 7 0 0 0 14 0M12 18v3'],
    ];
    $pilar = [
        ['Beradab', 'Membiasakan akhlak mulia, adab kepada guru, orang tua, dan sesama dalam kehidupan pesantren.', 'M12 21s-7-4.35-7-10a4 4 0 0 1 7-2.65A4 4 0 0 1 19 11c0 5.65-7 10-7 10Z'],
        ['Berpikir Kritis', 'Pembelajaran yang melatih bernalar, bertanya, dan memecahkan masalah dengan landasan ilmu.', 'M9.5 18h5M10 21h4M12 3a6 6 0 0 0-3.5 10.9V16h7v-2.1A6 6 0 0 0 12 3Z'],
        ['Berdakwah', 'Muhadharah dan pembinaan dakwah agar santri siap menyampaikan kebaikan kepada umat.', 'M4 11v2a1 1 0 0 0 1 1h2l5 4V6L7 10H5a1 1 0 0 0-1 1Zm12-2.5a4 4 0 0 1 0 7M18.5 6a7.5 7.5 0 0 1 0 12'],
        ['Tafaqquh Fiddin', "Pendalaman Al-Qur'an, hadits, bahasa Arab, dan kitab sesuai manhaj Persatuan Islam.", 'M12 6.5C10.3 5 7.8 4.5 4 4.5v13c3.8 0 6.3.5 8 2 1.7-1.5 4.2-2 8-2v-13c-3.8 0-6.3.5-8 2Zm0 0v13'],
    ];
@endphp

<x-site.layout :description="$school->headmaster_greeting ? \Illuminate\Support\Str::limit(strip_tags($school->headmaster_greeting), 150) : null">

    {{-- ================= HERO: identitas madrasah (ringkas) ================= --}}
    <section class="pola-girih relative overflow-hidden text-white">
        <x-site.ornamen jenis="bintang" class="putar-pelan pointer-events-none absolute -right-24 -top-24 size-96 text-emas-400/[0.07]" />

        <div class="relative mx-auto grid max-w-6xl items-center gap-8 px-4 py-10 sm:px-6 lg:grid-cols-12 lg:py-12">
            <div class="flex flex-col items-center gap-6 text-center sm:flex-row sm:items-center sm:text-left lg:col-span-8">
                <div class="lengkung-kecil shrink-0 rounded-b-2xl border-2 border-emas-400/70 bg-hijau-950/60 px-5 pb-5 pt-7 shadow-xl shadow-black/30">
                    <x-site.logo class="h-24 w-auto drop-shadow-[0_8px_16px_rgba(0,0,0,0.4)] sm:h-28" />
                </div>
                <div class="min-w-0 flex-1">
                    <p lang="ar" dir="rtl" class="font-klasik text-xl leading-[1.6] text-emas-300 sm:text-left" aria-label="Bismillahirrahmanirrahim">&#xFDFD;</p>
                    <p class="site-eyebrow !text-hijau-200">Madrasah Aliyah di {{ $school->city ?: 'Kabupaten Bandung' }}</p>
                    <p class="mt-3 text-xs font-bold uppercase tracking-[0.16em] text-hijau-100 sm:text-sm">Pesantren Persatuan Islam 84 Ciganitri</p>
                    <h1 class="mt-1 font-klasik text-4xl !font-bold leading-[1.1] sm:text-6xl">
                        <span class="teks-emas">{{ $school->name }}</span>
                    </h1>
                    <div class="mt-3 flex items-center justify-center gap-3 sm:justify-start">
                        <x-site.ornamen jenis="pembatas" class="hidden !text-emas-400 sm:flex" />
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-emas-300 sm:text-sm">Beradab • Berpikir Kritis • Berdakwah</p>
                    </div>
                    <div class="mt-6 flex flex-wrap justify-center gap-3 sm:justify-start">
                        <a href="{{ $urlSpmb }}" class="inline-flex min-h-11 items-center gap-2 rounded-full bg-emas-400 px-5 font-bold text-hijau-950 shadow-lg shadow-black/30 transition hover:-translate-y-0.5 hover:bg-emas-300">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-3v6m3-3h-6"/></svg>
                            Info SPMB{{ $spmb ? ' '.$spmb->academic_year : '' }}
                        </a>
                        <a href="{{ route('profil') }}" class="inline-flex min-h-11 items-center rounded-full border border-emas-400/50 px-5 font-semibold text-white transition hover:bg-white/10">Profil Madrasah</a>
                    </div>
                </div>
            </div>

            <div class="bingkai-ganda rounded-2xl bg-hijau-950/60 p-5 lg:col-span-4">
                @if ($school->vision)
                    <p class="text-xs font-bold uppercase tracking-wider text-emas-300">Visi</p>
                    <p class="mt-1 font-klasik text-lg italic leading-relaxed text-white/90">&ldquo;{{ $school->vision }}&rdquo;</p>
                @endif
                <dl @class(['grid grid-cols-3 gap-2 text-center lg:grid-cols-1 lg:text-left', 'mt-4 border-t border-emas-500/30 pt-4' => $school->vision])>
                    @foreach ($ringkas as $label => $nilai)
                        <div class="lg:flex lg:items-baseline lg:justify-between lg:gap-3">
                            <dt class="text-[0.65rem] font-bold uppercase tracking-wider text-emas-300 sm:text-xs">{{ $label }}</dt>
                            <dd class="mt-0.5 font-klasik text-base font-bold leading-snug lg:text-right lg:text-lg">{{ $nilai }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="mt-4 border-t border-emas-500/30 pt-4 text-center lg:flex lg:items-baseline lg:justify-between lg:gap-3 lg:text-left">
                    <p class="text-[0.65rem] font-bold uppercase tracking-wider text-emas-300 sm:text-xs">Ijazah</p>
                    <p class="mt-0.5 font-klasik text-base font-bold leading-snug lg:text-right lg:text-lg">{{ $ijazah }}</p>
                </div>
            </div>
        </div>

        <div class="pita-ornamen relative"></div>
    </section>

    {{-- ================= BERITA TERBARU (langsung di bawah identitas) ================= --}}
    @if ($posts->isNotEmpty())
        @php($utama = $posts->first())
        <section class="bg-white">
            <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
                <div class="flex items-end justify-between gap-4 border-b border-emas-500/30 pb-3">
                    <div>
                        <x-site.ornamen jenis="pembatas" />
                        <h2 class="mt-1 font-klasik text-3xl !font-bold sm:text-4xl">Berita Terbaru</h2>
                    </div>
                    <a href="{{ route('berita.index') }}" class="shrink-0 text-sm font-semibold text-garis hover:text-merah">Lihat semua <span aria-hidden="true">→</span></a>
                </div>

                <div class="mt-6 grid gap-8 lg:grid-cols-5">
                    <a href="{{ route('berita.show', $utama) }}" class="group block lg:col-span-3">
                        <div class="overflow-hidden rounded-2xl border border-emas-500/40 p-1.5">
                            <x-site.post-image :post="$utama" class="!rounded-xl transition group-hover:opacity-90" sizes="(min-width: 1024px) 60vw, 100vw" />
                        </div>
                        <p class="mt-4 text-sm text-tinta-pudar">
                            @if ($utama->category)<span class="mr-2 rounded-full bg-hijau-50 px-2.5 py-0.5 text-xs font-bold text-hijau-700">{{ $utama->category->name }}</span>@endif
                            {{ $utama->published_at->translatedFormat('j F Y') }}
                        </p>
                        <h3 class="mt-2 font-klasik text-2xl !font-bold leading-snug group-hover:text-merah sm:text-3xl">{{ $utama->title }}</h3>
                        @if ($utama->excerpt)
                            <p class="mt-2 line-clamp-3 text-tinta-pudar">{{ $utama->excerpt }}</p>
                        @endif
                    </a>

                    @if ($posts->count() > 1)
                        <ul class="divide-y divide-garis-muda lg:col-span-2">
                            @foreach ($posts->slice(1) as $post)
                                <li>
                                    <a href="{{ route('berita.show', $post) }}" class="group flex gap-4 py-4 first:pt-0">
                                        <x-site.post-image :post="$post" class="!aspect-[4/3] !w-28 shrink-0 !rounded-lg object-cover sm:!w-32" sizes="8rem" />
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs text-tinta-pudar">
                                                @if ($post->category)<span class="font-bold text-hijau-700">{{ $post->category->name }}</span> · @endif{{ $post->published_at->translatedFormat('j F Y') }}
                                            </p>
                                            <h3 class="mt-1 line-clamp-3 font-bold leading-snug group-hover:text-merah">{{ $post->title }}</h3>
                                        </div>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ================= SLIDE FOTO (jika ada) ================= --}}
    @if ($slides->isNotEmpty())
        <section class="pola-girih-terang bg-krem-50">
            <div class="mx-auto max-w-4xl px-4 pt-14 sm:px-6">
                <div class="lengkung bingkai-ganda overflow-hidden bg-white p-3 shadow-xl">
                    <div class="lengkung overflow-hidden">
                        <x-site.carousel :slides="$slides" />
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ================= SPMB ================= --}}
    <section class="pola-girih-terang bg-krem-50 px-4 pt-12 sm:px-6">
        <div class="bingkai-ganda relative mx-auto flex max-w-5xl flex-col items-center gap-5 rounded-2xl bg-white p-6 text-center shadow-lg sm:p-8 md:flex-row md:text-left">
            <x-site.ornamen jenis="sudut" class="pointer-events-none absolute left-2 top-2 size-10 text-emas-500/70" />
            <x-site.ornamen jenis="sudut" class="pointer-events-none absolute right-2 top-2 size-10 -scale-x-100 text-emas-500/70" />
            <div class="relative flex size-20 shrink-0 items-center justify-center">
                <x-site.ornamen jenis="bintang-isi" class="absolute inset-0 text-hijau-700" />
                <svg class="relative size-8 text-emas-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 2 8l10 5 10-5-10-5Zm-6 7.5V16c0 1.66 2.69 3 6 3s6-1.34 6-3v-5.5M22 8v6"/></svg>
            </div>
            <div class="flex-1">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-hijau-600">Sistem Penerimaan Murid Baru</p>
                <h2 class="mt-1 font-klasik text-2xl !font-bold leading-snug sm:text-3xl">
                    {{ $tahunSpmb ? "SPMB Tahun Ajaran {$tahunSpmb}" : 'Informasi SPMB' }}
                </h2>
                <p class="mt-1 text-sm text-tinta-pudar">Jadwal, rincian biaya, potongan biaya pendidikan, dan pendaftaran online tersedia di web SPMB madrasah.</p>
            </div>
            <a href="{{ $urlSpmb }}" class="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-full bg-hijau-700 px-6 font-bold text-white transition hover:bg-hijau-800">
                Buka Info SPMB <span aria-hidden="true">→</span>
            </a>
        </div>
    </section>

    {{-- ================= PILAR PENDIDIKAN ================= --}}
    <section class="pola-girih-terang bg-krem-50">
        <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
            <div class="mx-auto max-w-2xl text-center">
                <x-site.ornamen jenis="pembatas" class="justify-center" />
                <h2 class="mt-3 font-klasik text-4xl !font-bold sm:text-5xl">Mengapa {{ $namaPendek }}?</h2>
                <p class="mt-3 text-tinta-pudar">Pendidikan madrasah aliyah dalam lingkungan pesantren Persatuan Islam, membentuk santri yang berilmu dan berakhlak.</p>
            </div>
            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($pilar as $i => [$judul, $isi, $ikon])
                    <article class="lengkung-kecil bingkai-ganda group relative rounded-b-2xl bg-white px-6 pb-7 pt-10 text-center shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
                        
                        <div class="relative mx-auto flex size-16 items-center justify-center">
                            <x-site.ornamen jenis="bintang-isi" class="absolute inset-0 text-hijau-50 transition group-hover:text-hijau-700" />
                            <svg class="relative size-7 text-hijau-700 transition group-hover:text-emas-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon }}"/></svg>
                        </div>
                        <h3 class="mt-4 font-klasik text-2xl !font-bold">{{ $judul }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-tinta-pudar">{{ $isi }}</p>
                        <span lang="ar" class="mt-4 block font-klasik text-2xl leading-none text-emas-500" aria-hidden="true">﴿ {{ $angkaArab[$i] }} ﴾</span>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= PROGRAM PENDIDIKAN ================= --}}
    <section class="bg-white">
        <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
            <div class="grid gap-6 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-7">
                    <x-site.ornamen jenis="pembatas" />
                    <p class="site-eyebrow mt-2">Program Pendidikan</p>
                    <h2 class="mt-1 font-klasik text-4xl !font-bold">Ilmu, Adab, dan Al-Qur'an dalam Satu Lingkungan Pesantren</h2>
                </div>
                <p class="leading-relaxed text-tinta-pudar lg:col-span-5">
                    {{ $namaPendek }} memadukan kurikulum Madrasah Aliyah Kemenag dengan pendidikan kepesantrenan
                    Persatuan Islam (Persis), dengan pembinaan Al-Qur'an, akhlak, dan dakwah.
                </p>
            </div>

            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($program as $i => [$judul, $isi, $ikon])
                    <article class="bingkai-ganda rounded-2xl bg-krem-50 p-6">
                        <div class="flex items-center justify-between">
                            <span class="flex size-12 items-center justify-center rounded-xl bg-hijau-700 text-white" aria-hidden="true">
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon }}"/></svg>
                            </span>
                            <span lang="ar" class="font-klasik text-3xl leading-none text-emas-500" aria-hidden="true">{{ $angkaArab[$i] }}</span>
                        </div>
                        <h3 class="mt-5 font-klasik text-xl !font-bold">{{ $judul }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-tinta-pudar">{{ $isi }}</p>
                    </article>
                @endforeach
            </div>

            @if ($extracurriculars->isNotEmpty())
                <div class="mt-8 rounded-2xl bg-krem-50 p-6 ring-1 ring-emas-500/20">
                    <h3 class="font-klasik text-xl !font-bold">Ekstrakurikuler</h3>
                    <ul class="mt-4 flex flex-wrap gap-2">
                        @foreach ($extracurriculars as $ekskul)
                            <li class="rounded-full bg-white px-4 py-1.5 text-sm font-medium ring-1 ring-hijau-100">{{ $ekskul->name }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </section>

    {{-- ================= KEGIATAN & PRESTASI ================= --}}
    @if ($activities->isNotEmpty() || $achievements->isNotEmpty())
        <section class="bg-white">
            <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                <div class="text-center">
                    <x-site.ornamen jenis="pembatas" class="justify-center" />
                    <p class="site-eyebrow mt-2">Kehidupan Madrasah</p>
                    <h2 class="mt-1 font-klasik text-4xl !font-bold">Kegiatan dan Prestasi</h2>
                </div>

                <div class="mt-10 grid gap-6 md:grid-cols-2">
                    @if ($activities->isNotEmpty())
                        <section class="bingkai-ganda rounded-2xl bg-krem-50 p-6 sm:p-8">
                            <h3 class="font-klasik text-2xl !font-bold">Kegiatan Peserta Didik</h3>
                            <ul class="mt-4 space-y-3">
                                @foreach ($activities as $activity)
                                    <li class="flex items-start gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-hijau-100">
                                        <x-site.ornamen jenis="bintang" class="mt-0.5 size-6 shrink-0 text-emas-500" />
                                        <div>
                                            <h4 class="font-bold">{{ $activity->name }}</h4>
                                            @if ($activity->schedule)
                                                <p class="mt-0.5 text-sm text-tinta-pudar">{{ $activity->schedule }}</p>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                            <a href="{{ route('ekskul.index') }}" class="mt-4 inline-flex min-h-11 items-center font-semibold text-garis hover:text-merah">
                                Semua kegiatan <span class="ml-2" aria-hidden="true">→</span>
                            </a>
                        </section>
                    @endif

                    @if ($achievements->isNotEmpty())
                        <section class="pola-girih bingkai-ganda rounded-2xl p-6 text-white sm:p-8">
                            <h3 class="font-klasik text-2xl !font-bold text-emas-300">Prestasi Terbaru</h3>
                            <ul class="mt-4 space-y-3">
                                @foreach ($achievements as $achievement)
                                    <li class="flex items-start gap-3 rounded-xl bg-white/[0.07] p-4 ring-1 ring-emas-400/20">
                                        <span class="relative flex size-11 shrink-0 items-center justify-center" aria-hidden="true">
                                            <x-site.ornamen jenis="bintang-isi" class="absolute inset-0 text-emas-400" />
                                            <svg class="relative size-5 text-hijau-950" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4m-5-17h10v5a5 5 0 0 1-10 0V4Zm10 1h3v2a3 3 0 0 1-3 3M7 5H4v2a3 3 0 0 0 3 3"/></svg>
                                        </span>
                                        <div>
                                            <p class="text-xs font-semibold text-emas-300">{{ $achievement->levelLabel() }} · {{ $achievement->achieved_on->locale('id')->translatedFormat('j F Y') }}</p>
                                            <h4 class="mt-0.5 font-bold leading-snug">{{ $achievement->title }}</h4>
                                            @if ($achievement->achiever)
                                                <p class="mt-0.5 text-sm text-white/70">{{ $achievement->achiever }}</p>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                            <a href="{{ route('prestasi.index') }}" class="mt-4 inline-flex min-h-11 items-center font-semibold text-emas-300 hover:text-white">
                                Lihat prestasi madrasah <span class="ml-2" aria-hidden="true">→</span>
                            </a>
                        </section>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ================= PENGUMUMAN & AGENDA ================= --}}
    <section class="pola-girih-terang bg-krem-50">
        <div class="mx-auto grid max-w-6xl gap-6 px-4 py-16 sm:px-6 md:grid-cols-2">
            <div class="bingkai-ganda rounded-2xl bg-white p-6 shadow-sm sm:p-7">
                <div class="flex items-baseline justify-between gap-4 border-b border-emas-500/30 pb-3">
                    <h2 class="font-klasik text-3xl !font-bold">Pengumuman</h2>
                    <a href="{{ route('pengumuman.index') }}" class="text-sm font-semibold text-garis hover:text-merah">Lihat semua</a>
                </div>
                @forelse ($announcements as $announcement)
                    <article class="border-b border-garis-muda py-4 last:border-0">
                        <p class="text-sm text-tinta-pudar">
                            {{ $announcement->published_at->translatedFormat('j F Y') }}
                            @if ($announcement->is_important)
                                <span class="ml-2 rounded-full bg-emas-400 px-2 py-0.5 text-xs font-bold text-hijau-950">Penting</span>
                            @endif
                        </p>
                        <h3 class="mt-1 font-bold leading-snug">{{ $announcement->title }}</h3>
                        @if ($announcement->body)
                            <p class="mt-1 line-clamp-2 text-tinta-pudar">{{ $announcement->body }}</p>
                        @endif
                    </article>
                @empty
                    <p class="py-4 text-tinta-pudar">Belum ada pengumuman.</p>
                @endforelse
            </div>

            <div class="bingkai-ganda rounded-2xl bg-white p-6 shadow-sm sm:p-7">
                <div class="flex items-baseline justify-between gap-4 border-b border-emas-500/30 pb-3">
                    <h2 class="font-klasik text-3xl !font-bold">Agenda Madrasah</h2>
                    <a href="{{ route('agenda.index') }}" class="text-sm font-semibold text-garis hover:text-merah">Lihat semua</a>
                </div>
                <ul>
                    @forelse ($events as $event)
                        <li class="border-b border-garis-muda py-4 last:border-0">
                            <a href="{{ route('agenda.show', $event) }}" class="group flex gap-4">
                                <x-site.date-block :date="$event->starts_at" />
                                <span>
                                    <span class="block font-bold leading-snug group-hover:text-merah">{{ $event->title }}</span>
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

    {{-- ================= GALERI ================= --}}
    <section class="pola-girih relative overflow-hidden text-white">
        <div class="pita-ornamen"></div>
        <div class="relative mx-auto max-w-6xl px-4 py-16 sm:px-6">
            <div class="text-center">
                <x-site.ornamen jenis="pembatas" class="justify-center !text-emas-400" />
                <p class="site-eyebrow mt-2 !text-emas-300">Dokumentasi</p>
                <h2 class="mt-1 font-klasik text-4xl !font-bold">Cerita dalam Foto</h2>
            </div>
            @if ($albums->isNotEmpty())
                <ul class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($albums as $album)
                        <li>
                            <a href="{{ route('galeri.show', $album) }}" class="group block text-center">
                                <div class="lengkung rounded-b-2xl border border-emas-400/50 p-2">
                                    @if ($album->cover())
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($album->cover()) }}" alt="" loading="lazy"
                                             class="lengkung aspect-[4/5] w-full rounded-b-xl object-cover transition group-hover:opacity-90">
                                    @else
                                        <div class="lengkung flex aspect-[4/5] w-full items-center justify-center rounded-b-xl bg-white/10">
                                            <x-site.logo class="size-14" />
                                        </div>
                                    @endif
                                </div>
                                <h3 class="mt-3 font-klasik text-xl !font-bold group-hover:underline">{{ $album->title }}</h3>
                                <p class="mt-1 text-sm text-white/75">
                                    @if ($album->taken_on){{ $album->taken_on->locale('id')->translatedFormat('j F Y') }}, @endif{{ $album->photoCount() }} foto
                                </p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="bingkai-ganda mx-auto mt-8 max-w-2xl rounded-2xl bg-white/[0.06] p-6 text-center">
                    <p class="text-white/80">Dokumentasi kegiatan madrasah akan ditampilkan di sini setelah foto diterbitkan.</p>
                </div>
            @endif
            <div class="mt-8 text-center">
                <a href="{{ route('galeri.index') }}" class="inline-flex min-h-11 items-center rounded-full border border-emas-400/60 px-6 font-semibold hover:bg-white/10">
                    Buka galeri <span class="ml-2" aria-hidden="true">→</span>
                </a>
            </div>
        </div>
        <div class="pita-ornamen"></div>
    </section>

    {{-- ================= SAMBUTAN ================= --}}
    @if ($school->headmaster_greeting)
        <section class="pola-girih-terang bg-krem-50">
            <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                <div class="text-center">
                    <x-site.ornamen jenis="pembatas" class="justify-center" />
                    <h2 class="mt-3 font-klasik text-4xl !font-bold">Sambutan Kepala Madrasah</h2>
                </div>
                <div class="bingkai-ganda relative mt-10 grid gap-8 rounded-2xl bg-white p-6 shadow-sm sm:p-10 md:grid-cols-[14rem_1fr] md:gap-12">
                    <x-site.ornamen jenis="sudut" class="pointer-events-none absolute left-2 top-2 size-12 text-emas-500/60" />
                    <x-site.ornamen jenis="sudut" class="pointer-events-none absolute bottom-2 right-2 size-12 rotate-180 text-emas-500/60" />
                    <div class="text-center">
                        <div class="lengkung mx-auto w-44 rounded-b-2xl border-2 border-emas-500/60 p-1.5 md:w-full">
                            @if ($school->headmaster_photo)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($school->headmaster_photo) }}" alt="Foto {{ $school->headmaster_name ?: 'kepala madrasah' }}"
                                     class="lengkung aspect-[3/4] w-full rounded-b-xl object-cover" loading="lazy">
                            @else
                                <div class="lengkung flex aspect-[3/4] w-full items-center justify-center rounded-b-xl bg-hijau-50 text-hijau-200" aria-hidden="true">
                                    <svg class="size-16" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 1 1 9 0 4.5 4.5 0 0 1-9 0ZM3.751 20.105a8.25 8.25 0 0 1 16.498 0 .75.75 0 0 1-.437.695A18.683 18.683 0 0 1 12 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 0 1-.437-.695Z" clip-rule="evenodd"/></svg>
                                </div>
                            @endif
                        </div>
                        @if ($school->headmaster_name)
                            <p class="mt-3 font-klasik text-xl !font-bold">{{ $school->headmaster_name }}</p>
                        @endif
                        <p class="text-sm text-tinta-pudar">Kepala Madrasah</p>
                    </div>
                    <div class="relative max-w-2xl space-y-4 font-klasik text-xl leading-[1.75]">
                        <span class="pointer-events-none absolute -left-3 -top-10 font-klasik text-8xl leading-none text-emas-400/50" aria-hidden="true">&ldquo;</span>
                        @foreach (preg_split('/\R{2,}/', trim($school->headmaster_greeting)) as $paragraph)
                            <p class="relative">{{ $paragraph }}</p>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ================= AJAKAN DAFTAR + LOKASI ================= --}}
    <section class="bg-white">
        <div class="mx-auto grid max-w-6xl gap-6 px-4 py-16 sm:px-6 lg:grid-cols-5">
            <div class="pola-girih bingkai-ganda relative overflow-hidden rounded-3xl p-8 text-center text-white sm:p-10 lg:col-span-3">
                <x-site.ornamen jenis="bintang" class="putar-pelan pointer-events-none absolute -bottom-16 -right-16 size-64 text-emas-400/[0.12]" />
                <x-site.ornamen jenis="pembatas" class="relative justify-center !text-emas-400" />
                <p class="relative mt-2 text-xs font-bold uppercase tracking-[0.18em] text-emas-300">Bergabung bersama kami</p>
                <h2 class="relative mt-2 font-klasik text-3xl !font-bold leading-tight sm:text-4xl">Daftarkan putra-putri Anda di <span class="teks-emas">{{ $namaPendek }}</span></h2>
                <p class="relative mx-auto mt-3 max-w-lg text-white/80">Tersedia program asrama dan non-asrama, serta potongan biaya pendidikan bagi keluarga Persis/Persistri dan alumni MTs Persis Ciganitri.</p>
                <a href="{{ $urlSpmb }}" class="relative mt-6 inline-flex min-h-12 items-center gap-2 rounded-full bg-emas-400 px-6 font-bold text-hijau-950 shadow-lg shadow-black/20 transition hover:-translate-y-0.5 hover:bg-emas-300">
                    Info SPMB <span aria-hidden="true">→</span>
                </a>
            </div>

            <div class="bingkai-ganda rounded-3xl bg-krem-50 p-8 lg:col-span-2">
                <p class="site-eyebrow">Kunjungi Kami</p>
                <h2 class="mt-2 font-klasik text-3xl !font-bold">Lokasi dan Layanan Madrasah</h2>
                @if ($school->fullAddress())
                    <p class="mt-3 leading-relaxed text-tinta-pudar">{{ $school->fullAddress() }}</p>
                @endif
                <dl class="mt-4 space-y-2 text-sm">
                    @if ($school->school_hours)
                        <div><dt class="inline font-semibold">Jam layanan:</dt> <dd class="inline text-tinta-pudar">{{ $school->school_hours }}</dd></div>
                    @endif
                    @if ($school->phone)
                        <div><dt class="inline font-semibold">Telepon:</dt> <dd class="inline"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $school->phone) }}" class="text-tinta-pudar hover:text-merah">{{ $school->phone }}</a></dd></div>
                    @endif
                </dl>
                <div class="relative mt-6 flex flex-wrap gap-3">
                    @if ($school->mapUrl())
                        <a href="{{ $school->mapUrl() }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center rounded-full bg-hijau-700 px-5 font-semibold text-white hover:bg-hijau-800">Petunjuk Arah</a>
                    @endif
                    <a href="{{ route('kontak') }}" class="inline-flex min-h-11 items-center rounded-full border border-tinta/20 bg-white px-5 font-semibold hover:border-garis hover:text-garis">Hubungi Madrasah</a>
                </div>
            </div>
        </div>
    </section>
</x-site.layout>
