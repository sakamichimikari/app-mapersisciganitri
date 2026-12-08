{{-- Ornamen islami: bintang delapan (rub el hizb), pembatas judul, dan lengkung mihrab --}}
@props(['jenis' => 'bintang'])
@switch($jenis)
    @case('bintang')
        <svg {{ $attributes->merge(['viewBox' => '0 0 100 100', 'fill' => 'none', 'aria-hidden' => 'true']) }}>
            <g stroke="currentColor" stroke-width="1.6">
                <rect x="20" y="20" width="60" height="60"/>
                <rect x="20" y="20" width="60" height="60" transform="rotate(45 50 50)"/>
                <circle cx="50" cy="50" r="17"/>
                <circle cx="50" cy="50" r="7" fill="currentColor" fill-opacity=".35"/>
            </g>
        </svg>
        @break
    @case('pembatas')
        <div {{ $attributes->merge(['class' => 'flex items-center gap-2 text-emas-500', 'aria-hidden' => 'true']) }}>
            <span class="h-px w-8 bg-linear-to-r from-transparent to-current"></span>
            <svg viewBox="0 0 20 20" class="size-3.5"><path fill="currentColor" d="M10 0l2.9 7.1L20 10l-7.1 2.9L10 20l-2.9-7.1L0 10l7.1-2.9z"/></svg>
            <span class="h-px w-8 bg-linear-to-l from-transparent to-current"></span>
        </div>
        @break
    @case('gelombang')
        {{-- tepi bawah hero berbentuk deretan lengkung --}}
        <svg {{ $attributes->merge(['viewBox' => '0 0 1200 40', 'preserveAspectRatio' => 'none', 'aria-hidden' => 'true']) }}>
            <path fill="currentColor" d="M0 40V22c50 0 50-20 100-20s50 20 100 20 50-20 100-20 50 20 100 20 50-20 100-20 50 20 100 20 50-20 100-20 50 20 100 20 50-20 100-20 50 20 100 20 50-20 100-20 50 20 100 20 50-20 100-20 50 20 100 20v18z"/>
        </svg>
        @break
    @case('bintang-isi')
        {{-- bintang delapan (rub el hizb) padat, untuk latar ikon --}}
        <svg {{ $attributes->merge(['viewBox' => '0 0 100 100', 'aria-hidden' => 'true']) }}>
            <g fill="currentColor">
                <rect x="17" y="17" width="66" height="66" rx="4"/>
                <rect x="17" y="17" width="66" height="66" rx="4" transform="rotate(45 50 50)"/>
            </g>
        </svg>
        @break
    @case('sudut')
        {{-- ornamen sudut bingkai --}}
        <svg {{ $attributes->merge(['viewBox' => '0 0 60 60', 'fill' => 'none', 'aria-hidden' => 'true']) }}>
            <g stroke="currentColor" stroke-width="1.5">
                <path d="M2 58V14C2 7 7 2 14 2h44"/>
                <path d="M10 58V22c0-7 5-12 12-12h36"/>
                <path fill="currentColor" fill-opacity=".5" d="M14 14l3.5 7.5L25 25l-7.5 3.5L14 36l-3.5-7.5L3 25l7.5-3.5z" transform="translate(4 -4) scale(.8)"/>
            </g>
        </svg>
        @break
@endswitch
