<x-filament-panels::page>
    @php
        $tiles = $this->tiles();
        $tones = [
            'success' => 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400',
            'warning' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/10 dark:text-warning-400',
            'primary' => 'bg-primary-50 text-primary-700 dark:bg-primary-500/10 dark:text-primary-400',
            'gray' => 'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-300',
        ];
    @endphp

    <div>
        <p class="text-lg font-semibold">{{ $this->greeting() }}</p>
        <p class="text-sm text-gray-600 dark:text-gray-300">{{ now()->translatedFormat('l, j F Y') }}</p>
    </div>

    @if ($this->otpOffWarning())
        <div class="flex items-start gap-3 rounded-2xl border border-danger-200 bg-danger-50 p-4 text-sm text-danger-800 dark:border-danger-500/30 dark:bg-danger-500/10 dark:text-danger-300">
            <x-filament::icon icon="heroicon-o-exclamation-triangle" class="mt-0.5 size-5 shrink-0" />
            <p>
                <span class="font-semibold">Kode verifikasi (OTP) login sedang mati.</span>
                Semua akun masuk hanya dengan password. Nyalakan sebelum data siswa asli dimasukkan.
                <a href="{{ \App\Filament\Pages\SecuritySettings::getUrl() }}" wire:navigate class="font-semibold underline">Buka Pengaturan keamanan</a>
            </p>
        </div>
    @endif

    @if (empty($tiles))
        <x-filament::section>
            <p class="text-sm text-gray-600 dark:text-gray-300">Belum ada menu untuk akun Anda. Hubungi operator sekolah bila Anda seharusnya punya akses.</p>
        </x-filament::section>
    @else
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
            @foreach ($tiles as $tile)
                <a href="{{ $tile['url'] }}" wire:navigate
                   class="group flex flex-col gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-xs transition active:scale-[0.98] hover:border-gray-300 dark:border-white/10 dark:bg-gray-900">
                    <span class="flex size-10 items-center justify-center rounded-xl {{ $tones[$tile['tone']] }}">
                        <x-filament::icon :icon="$tile['icon']" class="size-5" />
                    </span>
                    <span>
                        <span class="block text-sm text-gray-600 dark:text-gray-300">{{ $tile['label'] }}</span>
                        <span class="mt-0.5 block text-lg font-semibold leading-snug">{{ $tile['value'] }}</span>
                        <span class="mt-1 block text-xs text-gray-500">{{ $tile['hint'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
