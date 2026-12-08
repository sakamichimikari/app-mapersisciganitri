@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'type' => 'website',
])

@php
    $siteName = $school->name ?: config('app.name');
    $pageTitle = $title ? "{$title} | " . ($school->short_name ?: $siteName) : $siteName;
    $metaDescription = \Illuminate\Support\Str::limit($description ?: "Website resmi {$siteName}: berita, agenda, pengumuman, info SPMB, dan kontak madrasah.", 160);
    $ogImage = $image ?: ($school->logo ? \Illuminate\Support\Facades\Storage::disk('public')->url($school->logo) : null);
    $important = \App\Models\Announcement::visible()->where('is_important', true)->first();
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta name="theme-color" content="#13261d">

    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:type" content="{{ $type }}">
    <meta property="og:title" content="{{ $title ?: $siteName }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:locale" content="id_ID">
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
    @endif

    @if ($school->logo)
        <link rel="icon" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($school->logo) }}">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    {{ $head ?? '' }}
</head>
<body class="site-body flex min-h-screen flex-col">
    <a href="#isi" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:font-medium">
        Langsung ke isi halaman
    </a>

    @isset($maintenancePreview)
        {{-- Hanya tampil untuk staf yang membuka lewat tombol "Pratinjau web" saat mode perawatan menyala. --}}
        <div class="sticky top-0 z-50 bg-orange-600 text-white shadow">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-4 gap-y-1 px-4 py-2 text-sm sm:px-6">
                <p class="flex-1"><span class="font-bold">Mode pratinjau.</span> Website sedang dalam perawatan; pengunjung melihat halaman pemberitahuan. Tampilan ini hanya terlihat oleh Anda.</p>
                <a href="{{ url('/admin') }}" class="font-semibold underline underline-offset-2">Kembali ke panel</a>
                <a href="{{ route('pratinjau.keluar') }}" class="font-semibold underline underline-offset-2">Keluar pratinjau</a>
            </div>
        </div>
    @endisset

    @if ($important && ! request()->routeIs('pengumuman.index'))
        <div class="bg-stabilo text-tinta">
            <div class="mx-auto flex max-w-6xl items-start gap-3 px-4 py-2.5 text-sm sm:items-center sm:px-6">
                <svg class="mt-0.5 size-5 shrink-0 sm:mt-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>
                <p>
                    <span class="font-semibold">{{ $important->title }}</span>
                    <a href="{{ route('pengumuman.index') }}" class="ml-1 underline underline-offset-2 hover:no-underline">Selengkapnya</a>
                </p>
            </div>
        </div>
    @endif

    <x-site.header />

    <main id="isi" class="site-main flex-1">
        {{ $slot }}
    </main>

    <x-site.footer />

    {{-- Livewire juga membawa Alpine.js (menu HP, carousel, form kontak). --}}
    @livewireScripts
</body>
</html>
