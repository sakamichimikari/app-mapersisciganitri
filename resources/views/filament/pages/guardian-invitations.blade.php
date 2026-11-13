<x-filament-panels::page>
    @php $rows = $this->rows(); @endphp

    <x-filament::section>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <label class="block min-w-48">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-200">Kelas</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input.select wire:model.live="classroomId">
                        @foreach ($this->classroomOptions() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
            {{ $this->inviteClassAction }}
        </div>

        <dl class="mt-4 flex flex-wrap gap-2 text-sm">
            @foreach ($rows->groupBy('status') as $status => $items)
                <x-filament::badge :color="$items->first()['color']">{{ $status }}: {{ $items->count() }}</x-filament::badge>
            @endforeach
        </dl>
    </x-filament::section>

    <x-filament::section>
        @if ($rows->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-300">Belum ada data orang tua/wali di kelas ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10">
                            <th class="py-2 pe-3 font-medium">Siswa</th>
                            <th class="py-2 pe-3 font-medium">Orang tua/wali</th>
                            <th class="py-2 pe-3 font-medium">Email</th>
                            <th class="py-2 pe-3 font-medium">Status</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2 pe-3">{{ $row['student'] }}</td>
                                <td class="py-2 pe-3">{{ $row['guardian']->name }} <span class="text-gray-500">({{ \App\Models\Guardian::RELATIONS[$row['guardian']->relation] ?? $row['guardian']->relation }})</span></td>
                                <td class="py-2 pe-3">{{ $row['guardian']->email ?: '-' }}</td>
                                <td class="py-2 pe-3"><x-filament::badge :color="$row['color']">{{ $row['status'] }}</x-filament::badge></td>
                                <td class="py-2 text-end">
                                    @if (in_array($row['status'], ['Terkirim', 'Dalam antrean', 'Kedaluwarsa'], true))
                                        {{ ($this->reinviteAction)(['guardian' => $row['guardian']->id]) }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-gray-500">Wali tanpa email belum bisa diundang. Lengkapi email lewat menu Siswa (bagian Orang tua/wali). Satu email hanya untuk satu wali.</p>
        @endif
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-panels::page>
