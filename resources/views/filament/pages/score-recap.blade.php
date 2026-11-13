<x-filament-panels::page>
    @php
        $options = $this->classroomOptions();
        $semesters = $this->semesterOptions();
        $subjects = $this->subjects();
        $recap = $this->recap();
        $rows = $recap['rows'];
        $format = fn ($v) => $v === null ? '-' : str_replace('.', ',', number_format($v, 1));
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
                <span class="text-sm font-medium text-gray-700 dark:text-gray-200">Semester</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input.select wire:model.live="semesterId">
                        @foreach ($semesters as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
        </div>
        <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">
            Rata-rata semua penilaian pada semester ini, skala 0–100. Nilai yang belum dirilis ke orang tua ikut dihitung.
        </p>
    </x-filament::section>

    <x-filament::section>
        @if ($rows->isEmpty() || $subjects->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-300">Belum ada data untuk kelas ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10">
                            <th class="py-2 pe-3 font-medium">No.</th>
                            <th class="py-2 pe-3 font-medium">Nama</th>
                            @foreach ($subjects as $subject)
                                <th class="py-2 pe-3 text-center font-medium" title="{{ $subject->name }} ({{ $recap['assessments'][$subject->id] ?? 0 }} penilaian)">{{ $subject->short_name ?: $subject->name }}</th>
                            @endforeach
                            <th class="py-2 text-end font-medium">Rata-rata</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2 pe-3 tabular-nums text-gray-400">{{ $loop->iteration }}</td>
                                <td class="py-2 pe-3 whitespace-nowrap">{{ $row['name'] }}</td>
                                @foreach ($row['averages'] as $value)
                                    <td @class(['py-2 pe-3 text-center tabular-nums', 'text-gray-400' => $value === null])>{{ $format($value) }}</td>
                                @endforeach
                                <td class="py-2 text-end font-medium tabular-nums">{{ $format($row['overall']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-gray-500">Tanda "-" berarti belum ada nilai. Arahkan kursor ke nama mapel untuk melihat jumlah penilaiannya.</p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
