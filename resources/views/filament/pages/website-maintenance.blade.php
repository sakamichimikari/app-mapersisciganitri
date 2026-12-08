<x-filament-panels::page>
    @php($state = $this->state())

    <x-filament::section>
        <x-slot name="heading">Status website publik</x-slot>
        <x-slot name="description">Gunakan saat data website sedang diperbarui. Panel admin dan portal orang tua tidak terpengaruh.</x-slot>

        <div class="space-y-4 text-sm">
            <div class="flex items-start gap-3">
                <x-filament::badge :color="$state['active'] ? 'warning' : 'success'">{{ $state['active'] ? 'Sedang perawatan' : 'Tampil normal' }}</x-filament::badge>
                <p class="text-gray-700 dark:text-gray-200">
                    @if ($state['active'])
                        Pengunjung melihat halaman "Website Sedang Diperbarui" beserta tombol Info SPMB. Anda tetap bisa melihat website lewat tombol "Pratinjau web".
                    @else
                        Website tampil seperti biasa untuk semua pengunjung.
                    @endif
                </p>
            </div>

            @if ($state['active'])
                <div class="rounded-lg bg-gray-50 p-3 text-gray-700 dark:bg-white/5 dark:text-gray-200">
                    <p class="font-semibold">Pesan untuk pengunjung:</p>
                    <p class="mt-1">{{ $state['message'] }}</p>
                    @if ($state['until'])
                        <p class="mt-1">Perkiraan selesai: {{ $state['until'] }}</p>
                    @endif
                </div>
            @endif

            @if ($text = $this->lastChangeText())
                <p class="text-gray-500">{{ $text }}</p>
            @endif

            <ul class="list-disc space-y-1 ps-5 text-gray-600 dark:text-gray-300">
                <li>Tombol "Pratinjau web" membuka website apa adanya selama 2 jam, hanya untuk akun Anda di peramban ini.</li>
                <li>Tautan Info SPMB tetap bisa dibuka pengunjung selama perawatan.</li>
            </ul>

            <div class="flex flex-wrap gap-3">
                @if ($state['active'])
                    {{ $this->disableAction }}
                    {{ $this->editMessageAction }}
                @else
                    {{ $this->enableAction }}
                @endif
                {{ $this->previewAction }}
            </div>
        </div>
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-panels::page>
