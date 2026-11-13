<x-filament-panels::page>
    @php
        $options = $this->classroomOptions();
        $rows = $this->rows();
    @endphp

    <x-filament::section>
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-200">Kelas</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input.select wire:model.live="classroomId">
                        @foreach ($options as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
            <label class="block">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-200">Bulan</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input type="month" wire:model.live="month" max="{{ today()->format('Y-m') }}" />
                </x-filament::input.wrapper>
            </label>
        </div>
        <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">
            {{ \Carbon\Carbon::parse($month.'-01')->translatedFormat('F Y') }}: absensi tercatat pada {{ $this->schoolDays() }} hari sekolah.
        </p>
    </x-filament::section>

    <x-filament::section>
        @if ($rows->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-300">Belum ada data untuk kelas ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10">
                            <th class="py-2 pe-3 font-medium">No.</th>
                            <th class="py-2 pe-3 font-medium">Nama</th>
                            @foreach (\App\Models\Attendance::STATUSES as $code => $label)
                                <th class="py-2 pe-3 text-center font-medium" title="{{ $label }}">{{ $code }}</th>
                            @endforeach
                            <th class="py-2 text-end font-medium">Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2 pe-3 tabular-nums text-gray-400">{{ $loop->iteration }}</td>
                                <td class="py-2 pe-3">{{ $row['name'] }}</td>
                                @foreach ($row['counts'] as $code => $count)
                                    <td @class(['py-2 pe-3 text-center tabular-nums', 'font-semibold text-danger-600' => $code === 'A' && $count > 0, 'text-gray-400' => $count === 0])>{{ $count }}</td>
                                @endforeach
                                <td class="py-2 text-end tabular-nums">{{ $row['rate'] !== null ? str_replace('.', ',', $row['rate']).'%' : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-gray-500">H = hadir, S = sakit, I = izin, A = alpa (tanpa keterangan).</p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
