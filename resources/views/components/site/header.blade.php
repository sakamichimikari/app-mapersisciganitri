@php
    $menu = [
        ['label' => 'Beranda', 'route' => 'home', 'active' => 'home'],
        ['label' => 'Profil', 'route' => 'profil', 'active' => ['profil', 'halaman.*']],
        ['label' => 'Guru & Staf', 'route' => 'guru.index', 'active' => 'guru.*'],
        ['label' => 'Berita', 'route' => 'berita.index', 'active' => 'berita.*'],
        ['label' => 'Agenda', 'route' => 'agenda.index', 'active' => ['agenda.*', 'pengumuman.*']],
        ['label' => 'Kesiswaan', 'active' => ['prestasi.*', 'ekskul.*', 'galeri.*'], 'children' => [
            ['label' => 'Prestasi', 'route' => 'prestasi.index', 'active' => 'prestasi.*'],
            ['label' => 'Ekstrakurikuler', 'route' => 'ekskul.index', 'active' => 'ekskul.*'],
            ['label' => 'Galeri Kegiatan', 'route' => 'galeri.index', 'active' => 'galeri.*'],
        ]],
        ['label' => 'Kontak', 'route' => 'kontak', 'active' => 'kontak'],
    ];
@endphp

<header x-data="{ open: false }" class="site-header sticky top-0 z-40 border-b border-white/15 bg-tinta text-white">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
        <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3">
            <x-site.logo class="size-11 shrink-0 rounded-full border border-garis-muda bg-white p-1 shadow-sm" />
            <span class="min-w-0 leading-tight">
                <span class="block truncate text-[0.95rem] font-semibold tracking-tight">{{ \Illuminate\Support\Str::upper($school->name ?: config('app.name')) }}</span>
                <span class="mt-0.5 block truncate text-[0.68rem] font-medium uppercase tracking-[0.12em] text-white/70">{{ $school->city ?: 'Kabupaten Bandung' }}</span>
            </span>
        </a>

        <nav class="hidden lg:block" aria-label="Menu utama">
            <ul class="flex items-center gap-1 text-[0.95rem]">
                @foreach ($menu as $item)
                    @php $isActive = request()->routeIs(...(array) $item['active']); @endphp
                    @if (isset($item['children']))
                        <li class="relative" x-data="{ sub: false }" @click.outside="sub = false" @keydown.escape="sub = false">
                            <button type="button" @click="sub = ! sub" :aria-expanded="sub.toString()"
                                    @class([
                                        'inline-flex items-center gap-1 rounded-md px-3 py-2 transition-colors',
                                        'bg-stabilo font-semibold text-tinta' => $isActive,
                                        'text-white/90 hover:bg-white/10 hover:text-white' => ! $isActive,
                                    ])>
                                {{ $item['label'] }}
                                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                            </button>
                            <ul x-show="sub" x-cloak x-transition.opacity.duration.100ms
                                class="absolute left-0 top-full mt-1 w-56 rounded-md border border-garis-muda bg-white py-1 shadow-lg">
                                @foreach ($item['children'] as $child)
                                    @php $childActive = request()->routeIs(...(array) $child['active']); @endphp
                                    <li>
                                        <a href="{{ route($child['route']) }}"
                                           @class([
                                               'block px-4 py-2',
                                               'font-semibold text-merah' => $childActive,
                                               'text-tinta hover:bg-garis-muda/60' => ! $childActive,
                                           ])
                                           @if ($childActive) aria-current="page" @endif>{{ $child['label'] }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @else
                        <li>
                            <a href="{{ route($item['route']) }}"
                               @class([
                                   'rounded-md px-3 py-2 transition-colors',
                                   'bg-stabilo font-semibold text-tinta' => $isActive,
                                   'text-white/90 hover:bg-white/10 hover:text-white' => ! $isActive,
                               ])
                               @if ($isActive) aria-current="page" @endif>
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
        </nav>

        <a href="{{ config('services.psb.url') }}" class="hidden min-h-10 shrink-0 items-center rounded-md bg-stabilo px-4 text-[0.95rem] font-bold text-tinta shadow-sm hover:bg-white lg:inline-flex">
            Info SPMB
        </a>

        <button type="button"
                class="inline-flex size-11 items-center justify-center rounded-md text-white hover:bg-white/10 lg:hidden"
                @click="open = ! open"
                :aria-expanded="open.toString()"
                aria-controls="menu-hp">
            <span class="sr-only">Buka menu</span>
            <svg x-show="! open" class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            <svg x-show="open" x-cloak class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>

    <nav id="menu-hp" x-show="open" x-collapse x-cloak class="max-h-[calc(100dvh-4.5rem)] overflow-y-auto border-t border-white/15 bg-tinta lg:hidden" aria-label="Menu utama">
        <ul class="mx-auto max-w-6xl px-4 py-2 sm:px-6">
            @foreach ($menu as $item)
                @if (isset($item['children']))
                    <li>
                        <p class="px-3 pb-1 pt-3 text-sm font-semibold text-white/65">{{ $item['label'] }}</p>
                        <ul>
                            @foreach ($item['children'] as $child)
                                @php $childActive = request()->routeIs(...(array) $child['active']); @endphp
                                <li>
                                    <a href="{{ route($child['route']) }}"
                                       @class([
                                           'block rounded-md py-3 pe-3 ps-6 text-base',
                                           'bg-stabilo font-semibold text-tinta' => $childActive,
                                           'text-white/90 hover:bg-white/10 hover:text-white' => ! $childActive,
                                       ])
                                       @if ($childActive) aria-current="page" @endif>{{ $child['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    @php $isActive = request()->routeIs(...(array) $item['active']); @endphp
                    <li>
                        <a href="{{ route($item['route']) }}"
                           @class([
                               'block rounded-md px-3 py-3 text-base',
                               'bg-stabilo font-semibold text-tinta' => $isActive,
                               'text-white/90 hover:bg-white/10 hover:text-white' => ! $isActive,
                           ])
                           @if ($isActive) aria-current="page" @endif>
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endif
            @endforeach
            <li class="py-3">
                <a href="{{ config('services.psb.url') }}" class="flex min-h-12 items-center justify-center rounded-md bg-stabilo px-4 text-base font-bold text-tinta">Info SPMB</a>
            </li>
        </ul>
    </nav>
</header>
