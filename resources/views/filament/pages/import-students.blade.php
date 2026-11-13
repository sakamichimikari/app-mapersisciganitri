<x-filament-panels::page>
    @if (empty($previewRows))
        <x-filament::section>
            <form wire:submit="check" class="space-y-4">
                {{ $this->form }}
                <x-filament::button type="submit" icon="heroicon-o-magnifying-glass">
                    Periksa file
                </x-filament::button>
            </form>
        </x-filament::section>

        <x-filament::section heading="Kolom yang dikenali" collapsible collapsed>
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Judul kolom dicari otomatis di 15 baris pertama. Minimal harus ada <strong>Nama</strong>, <strong>JK</strong>, dan <strong>NISN</strong> (atau NIK).
                Kolom lain yang dikenali: NIPD, Tempat Lahir, Tanggal Lahir, NIK, No KK, Agama, Alamat, RT, RW, Kelurahan, Kecamatan, Rombel Saat Ini, Nama Ibu, Nama Ayah, HP.
                Bila format ekspor Dapodik berbeda, salin datanya ke <strong>templat</strong> (tombol "Unduh templat").
            </p>
        </x-filament::section>
    @else
        <x-filament::section>
            <div class="flex flex-wrap items-center gap-3">
                <x-filament::badge color="success">{{ $summary['new'] ?? 0 }} siswa baru</x-filament::badge>
                <x-filament::badge color="info">{{ $summary['update'] ?? 0 }} diperbarui</x-filament::badge>
                <x-filament::badge color="gray">{{ $summary['unchanged'] ?? 0 }} tidak berubah</x-filament::badge>
                <x-filament::badge color="danger">{{ $summary['error'] ?? 0 }} bermasalah (dilewati)</x-filament::badge>
            </div>

            @if ($unknownHeaders)
                <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">
                    Kolom yang tidak dipakai: {{ implode(', ', array_slice($unknownHeaders, 0, 12)) }}{{ count($unknownHeaders) > 12 ? ', …' : '' }}
                </p>
            @endif

            <div class="mt-4 flex flex-wrap gap-3">
                <x-filament::button wire:click="import" wire:loading.attr="disabled" icon="heroicon-o-check"
                    :disabled="($summary['new'] ?? 0) + ($summary['update'] ?? 0) === 0">
                    Simpan ke data siswa
                </x-filament::button>
                <x-filament::button wire:click="cancel" color="gray">Batal</x-filament::button>
            </div>
        </x-filament::section>

        <x-filament::section heading="Pratinjau">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10">
                            <th class="py-2 pe-3 font-medium">Baris</th>
                            <th class="py-2 pe-3 font-medium">Nama</th>
                            <th class="py-2 pe-3 font-medium">NISN</th>
                            <th class="py-2 pe-3 font-medium">Kelas</th>
                            <th class="py-2 font-medium">Hasil</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($previewRows as $row)
                            <tr class="border-b border-gray-100 align-top dark:border-white/5">
                                <td class="py-2 pe-3 tabular-nums text-gray-500">{{ $row['line'] }}</td>
                                <td class="py-2 pe-3">{{ $row['name'] ?? '-' }}</td>
                                <td class="py-2 pe-3 tabular-nums">{{ $row['nisn'] ?? '-' }}</td>
                                <td class="py-2 pe-3">{{ $row['classroom'] ?? '-' }}</td>
                                <td class="py-2">
                                    @switch($row['status'])
                                        @case('new') <x-filament::badge color="success">Baru</x-filament::badge> @break
                                        @case('update') <x-filament::badge color="info">Diperbarui ({{ $row['changes'] }} data)</x-filament::badge> @break
                                        @case('unchanged') <x-filament::badge color="gray">Tidak berubah</x-filament::badge> @break
                                        @default
                                            <x-filament::badge color="danger">Bermasalah</x-filament::badge>
                                            <span class="mt-1 block text-xs text-danger-600">{{ implode('; ', $row['errors']) }}</span>
                                    @endswitch
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
