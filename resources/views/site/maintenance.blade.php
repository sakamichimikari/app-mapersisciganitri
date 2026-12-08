@php
    $siteName = $school->name ?: config('app.name');
    $urlSpmb = config('services.psb.url');
    $wa = $school->whatsapp ? preg_replace('/\D/', '', $school->whatsapp) : null;
    if ($wa && str_starts_with($wa, '0')) {
        $wa = '62'.substr($wa, 1);
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Sedang Diperbarui | {{ $siteName }}</title>
    <meta name="theme-color" content="#13261d">
    @if ($school->logo)
        <link rel="icon" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($school->logo) }}">
    @endif
    @vite(['resources/css/app.css'])
</head>
<body class="site-body pola-girih flex min-h-screen flex-col text-white">
    <main class="flex flex-1 items-center justify-center px-4 py-12">
        <div class="w-full max-w-2xl text-center">
            <div class="lengkung-kecil mx-auto inline-block rounded-b-2xl border-2 border-emas-400/70 bg-hijau-950/60 px-5 pb-5 pt-7 shadow-xl shadow-black/30">
                <x-site.logo class="h-24 w-auto" />
            </div>
            <p class="mt-5 text-xs font-bold uppercase tracking-[0.18em] text-hijau-100 sm:text-sm">Pesantren Persatuan Islam 84 Ciganitri</p>
            <p class="mt-1 font-klasik text-3xl font-bold sm:text-4xl"><span class="teks-emas">{{ $siteName }}</span></p>

            <div class="bingkai-ganda mt-8 rounded-2xl bg-hijau-950/70 p-6 sm:p-8">
                <x-site.ornamen jenis="pembatas" class="justify-center !text-emas-400" />
                <h1 class="mt-3 font-klasik text-3xl !font-bold sm:text-4xl">Website Sedang Diperbarui</h1>
                <p class="mx-auto mt-3 max-w-lg leading-relaxed text-white/85">{{ $maintenance['message'] }}</p>
                @if ($maintenance['until'])
                    <p class="mt-3 text-sm text-emas-300">Perkiraan selesai: <span class="font-semibold">{{ $maintenance['until'] }}</span></p>
                @endif
            </div>

            {{-- Informasi SPMB tetap tersedia selama perawatan --}}
            <div class="mt-6 rounded-2xl bg-white p-6 text-left text-tinta shadow-2xl shadow-black/30 sm:flex sm:items-center sm:gap-6 sm:p-7">
                <div class="relative mx-auto flex size-16 shrink-0 items-center justify-center sm:mx-0">
                    <x-site.ornamen jenis="bintang-isi" class="absolute inset-0 text-hijau-700" />
                    <svg class="relative size-7 text-emas-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3 2 8l10 5 10-5-10-5Zm-6 7.5V16c0 1.66 2.69 3 6 3s6-1.34 6-3v-5.5M22 8v6"/></svg>
                </div>
                <div class="mt-4 flex-1 text-center sm:mt-0 sm:text-left">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-hijau-600">Sistem Penerimaan Murid Baru</p>
                    <h2 class="mt-1 font-klasik text-2xl !font-bold">{{ $spmb?->academic_year ? "Info SPMB {$spmb->academic_year}" : 'Info SPMB' }}</h2>
                    <p class="mt-1 text-sm text-tinta-pudar">Jadwal, rincian biaya, potongan biaya pendidikan, dan pendaftaran online tetap dapat diakses.</p>
                </div>
                <a href="{{ $urlSpmb }}" class="mt-4 inline-flex min-h-12 w-full shrink-0 items-center justify-center gap-2 rounded-full bg-emas-400 px-6 font-bold text-hijau-950 transition hover:bg-emas-300 sm:mt-0 sm:w-auto">
                    Buka Info SPMB <span aria-hidden="true">→</span>
                </a>
            </div>

            @if ($wa || $school->phone || $school->email)
                <p class="mt-8 text-sm text-white/75">
                    Ada keperluan mendesak?
                    @if ($wa)
                        <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="font-semibold text-emas-300 underline underline-offset-2">WhatsApp madrasah</a>
                    @elseif ($school->phone)
                        Telepon <a href="tel:{{ preg_replace('/[^0-9+]/', '', $school->phone) }}" class="font-semibold text-emas-300 underline underline-offset-2">{{ $school->phone }}</a>
                    @endif
                    @if ($school->email)
                        {{ $wa || $school->phone ? 'atau email' : 'Email' }} <a href="mailto:{{ $school->email }}" class="font-semibold text-emas-300 underline underline-offset-2">{{ $school->email }}</a>
                    @endif
                </p>
            @endif
        </div>
    </main>
    <div class="pita-ornamen" aria-hidden="true"></div>
    <p class="bg-hijau-950 py-4 text-center text-xs text-white/60">&copy; {{ now()->year }} {{ $siteName }}</p>
</body>
</html>
