@auth
    @php $items = \App\Filament\Support\MobileNav::items(); @endphp

    {{-- Tab bar bawah: hanya di layar kecil, agar panel terasa seperti aplikasi. --}}
    <nav class="sekolah-tabbar lg:hidden" aria-label="Navigasi utama">
        @foreach ($items as $item)
            <a href="{{ $item['url'] }}" wire:navigate.hover @class(['sekolah-tabbar__item', 'is-active' => $item['active']])
               @if ($item['active']) aria-current="page" @endif>
                <x-filament::icon :icon="$item['icon']" class="sekolah-tabbar__icon" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach

        <button type="button" class="sekolah-tabbar__item" x-data x-on:click="$store.sidebar.open()" aria-label="Buka semua menu">
            <x-filament::icon icon="heroicon-o-squares-2x2" class="sekolah-tabbar__icon" />
            <span>Lainnya</span>
        </button>
    </nav>
@endauth
