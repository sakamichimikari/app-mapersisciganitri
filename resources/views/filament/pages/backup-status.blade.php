<x-filament-panels::page>
    @php
        $backups = $this->localBackups();
        $offsite = $this->offsite();
        $status = $offsite->status();
    @endphp

    <x-filament::section>
        <x-slot name="heading">Ringkasan</x-slot>
        <ul class="space-y-3 text-sm">
            <li class="flex items-start gap-3">
                <x-filament::badge :color="$this->newestIsRecent() ? 'success' : 'danger'">{{ $this->newestIsRecent() ? 'Baik' : 'Perlu dicek' }}</x-filament::badge>
                <span class="text-gray-700 dark:text-gray-200">
                    Backup di server:
                    {{ $backups->isEmpty() ? 'belum ada.' : 'terakhir '.$backups->first()['date']->translatedFormat('l, j F Y H.i').'.' }}
                    Dibuat otomatis setiap malam, disimpan 30 hari.
                </span>
            </li>
            <li class="flex items-start gap-3">
                <x-filament::badge :color="$this->encrypted() ? 'success' : 'danger'">{{ $this->encrypted() ? 'Baik' : 'Bahaya' }}</x-filament::badge>
                <span class="text-gray-700 dark:text-gray-200">
                    {{ $this->encrypted() ? 'File backup terenkripsi dengan password backup sekolah.' : 'Password backup belum diisi: backup tidak dijalankan. Hubungi pengelola teknis.' }}
                </span>
            </li>
            <li class="flex items-start gap-3">
                @if (! $offsite->isConfigured())
                    <x-filament::badge color="warning">Belum diatur</x-filament::badge>
                    <span class="text-gray-700 dark:text-gray-200">Salinan ke Google Drive sekolah belum disambungkan. Sampai diatur, unduh backup terbaru ke penyimpanan sekolah setiap minggu.</span>
                @elseif ($offsite->isStale())
                    <x-filament::badge color="danger">Perlu dicek</x-filament::badge>
                    <span class="text-gray-700 dark:text-gray-200">
                        Salinan Google Drive belum diperbarui lebih dari {{ \App\Backup\OffsiteBackup::MAX_AGE_HOURS }} jam.
                        @if (! empty($status['last_error'])) Galat terakhir: {{ $status['last_error'] }} @endif
                    </span>
                @else
                    <x-filament::badge color="success">Baik</x-filament::badge>
                    <span class="text-gray-700 dark:text-gray-200">
                        Salinan Google Drive terakhir: {{ \Carbon\CarbonImmutable::parse($status['last_success_at'])->translatedFormat('l, j F Y H.i') }}.
                    </span>
                @endif
            </li>
        </ul>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Backup di server</x-slot>
        @if ($backups->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-300">Belum ada backup.</p>
        @else
            <ul class="divide-y divide-gray-100 text-sm dark:divide-white/5">
                @foreach ($backups as $backup)
                    <li class="flex justify-between gap-3 py-2">
                        <span class="text-gray-800 dark:text-gray-100">{{ $backup['date']->translatedFormat('j F Y H.i') }}</span>
                        <span class="tabular-nums text-gray-500">{{ $backup['size'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
        <p class="mt-3 text-xs text-gray-500">Memulihkan backup butuh password backup, APP_KEY, dan BLIND_INDEX_KEY dari amplop rahasia sekolah. Lihat Buku Panduan Operator, bagian "Memeriksa backup data".</p>
    </x-filament::section>
</x-filament-panels::page>
