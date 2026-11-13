@php $history = $this->history(); @endphp

@if ($history->isNotEmpty())
    <x-filament::section heading="Riwayat pengajuan">
        <ul class="divide-y divide-gray-100 text-sm dark:divide-white/5">
            @foreach ($history as $item)
                <li class="flex flex-wrap items-start justify-between gap-2 py-2">
                    <span>
                        {{ $item->created_at->translatedFormat('j F Y') }}:
                        {{ collect(array_keys($item->payload))->map(fn ($k) => \App\Models\ChangeRequest::ALLOWED[$k] ?? $k)->implode(', ') }}
                        @if ($item->status === 'ditolak' && $item->reason)
                            <span class="block text-gray-500">Alasan: {{ $item->reason }}</span>
                        @endif
                    </span>
                    <x-filament::badge :color="['menunggu' => 'warning', 'diverifikasi' => 'info', 'disetujui' => 'success', 'ditolak' => 'danger'][$item->status]">
                        {{ \App\Models\ChangeRequest::STATUSES[$item->status] }}
                    </x-filament::badge>
                </li>
            @endforeach
        </ul>
    </x-filament::section>
@endif
