<x-filament-panels::page>
    @php
        $student = $this->student();
        $classroom = $student->currentClassroom();
    @endphp

    <x-filament::tabs>
        <x-filament::tabs.item :active="$tab === 'profil'" wire:click="$set('tab', 'profil')">Profil</x-filament::tabs.item>
        <x-filament::tabs.item :active="$tab === 'kehadiran'" wire:click="$set('tab', 'kehadiran')">Kehadiran</x-filament::tabs.item>
        <x-filament::tabs.item :active="$tab === 'nilai'" wire:click="$set('tab', 'nilai')">Nilai</x-filament::tabs.item>
    </x-filament::tabs>

    @if ($tab === 'profil')
        <x-filament::section>
            <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                @foreach ([
                    'Nama lengkap' => $student->name,
                    'NISN' => $student->nisn,
                    'Kelas' => $classroom ? 'Kelas '.$classroom->name : null,
                    'Wali kelas' => $classroom?->homeroomTeacher?->name,
                    'Jenis kelamin' => $student->gender === 'L' ? 'Laki-laki' : 'Perempuan',
                    'Tempat, tanggal lahir' => trim(($student->birth_place ? $student->birth_place.', ' : '').($student->birth_date?->translatedFormat('j F Y') ?? '')),
                    'NIK' => $student->maskedNik(),
                    'Alamat' => collect([$student->address, $student->rt ? 'RT '.$student->rt : null, $student->rw ? 'RW '.$student->rw : null, $student->village, $student->district])->filter()->implode(', '),
                ] as $label => $value)
                    <div>
                        <dt class="text-sm text-gray-500">{{ $label }}</dt>
                        <dd class="mt-0.5 font-medium">{{ filled($value) ? $value : '-' }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="mt-6 text-sm text-gray-600 dark:text-gray-300">Ada data yang tidak sesuai? Ajukan perbaikan, nanti diperiksa wali kelas dan disetujui operator sekolah.</p>
            @if (class_exists(\App\Filament\Ortu\Pages\RequestDataChange::class))
                <x-filament::button tag="a" class="mt-3" color="gray" icon="heroicon-o-pencil-square"
                    :href="\App\Filament\Ortu\Pages\RequestDataChange::getUrl(['student' => $student->ulid])">
                    Ajukan perubahan data
                </x-filament::button>
            @endif
        </x-filament::section>
    @elseif ($tab === 'kehadiran')
        @php $records = $this->absences(); @endphp
        <x-filament::section>
            <label class="block max-w-xs">
                <span class="text-sm font-medium">Bulan</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input type="month" wire:model.live="month" max="{{ today()->format('Y-m') }}" />
                </x-filament::input.wrapper>
            </label>
            <dl class="mt-4 grid grid-cols-4 gap-2 text-center">
                @foreach (\App\Models\Attendance::STATUSES as $code => $label)
                    <div class="rounded-lg border border-gray-200 py-2 dark:border-white/10">
                        <dd class="text-lg font-semibold tabular-nums">{{ $records->where('status', $code)->count() }}</dd>
                        <dt class="text-xs text-gray-500">{{ $label }}</dt>
                    </div>
                @endforeach
            </dl>
            @php $absent = $records->where('status', '!=', 'H'); @endphp
            @if ($records->isEmpty())
                <p class="mt-4 text-sm text-gray-600 dark:text-gray-300">Belum ada catatan kehadiran pada bulan ini.</p>
            @elseif ($absent->isEmpty())
                <p class="mt-4 text-sm text-gray-600 dark:text-gray-300">Hadir setiap hari sekolah pada bulan ini.</p>
            @else
                <ul class="mt-4 divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($absent as $record)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                            <span>{{ $record->date->translatedFormat('l, j F Y') }}</span>
                            <span>
                                <x-filament::badge :color="['S' => 'info', 'I' => 'warning', 'A' => 'danger'][$record->status]">{{ \App\Models\Attendance::STATUSES[$record->status] }}</x-filament::badge>
                                @if ($record->note) <span class="ms-1 text-gray-500">{{ $record->note }}</span> @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
    @else
        @php $subjects = $this->scoresBySubject(); @endphp
        @if ($subjects->isEmpty())
            <x-filament::section>
                <p class="text-sm text-gray-600 dark:text-gray-300">Belum ada nilai yang dibagikan guru pada semester ini.</p>
            </x-filament::section>
        @else
            @foreach ($subjects as $subject => $items)
                <x-filament::section :heading="$subject">
                    <ul class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($items as $item)
                            <li class="flex flex-wrap items-start justify-between gap-3 py-2 text-sm">
                                <span>
                                    <span class="font-medium">{{ $item['assessment']->title }}</span>
                                    @if ($item['assessment']->date)<span class="block text-gray-500">{{ $item['assessment']->date->translatedFormat('j F Y') }}</span>@endif
                                    @if ($item['note'])<span class="block text-gray-600 dark:text-gray-300">Catatan guru: {{ $item['note'] }}</span>@endif
                                </span>
                                <span class="text-base font-semibold tabular-nums">
                                    {{ $item['score'] !== null ? rtrim(rtrim(number_format($item['score'], 2, ',', ''), '0'), ',') : '-' }}<span class="text-xs font-normal text-gray-500">/{{ $item['assessment']->max_score }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </x-filament::section>
            @endforeach
        @endif
    @endif
</x-filament-panels::page>
