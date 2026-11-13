<x-filament-panels::page>
    @php
        $students = $this->students();
        $options = $this->classroomOptions();
        $canEdit = $this->canEdit();
        $counts = collect(\App\Models\Attendance::STATUSES)->map(fn ($label, $code) => collect($statuses)->filter(fn ($s) => $s === $code)->count());
        $colors = ['H' => 'bg-success-600 text-white border-success-600', 'S' => 'bg-info-600 text-white border-info-600', 'I' => 'bg-warning-500 text-white border-warning-500', 'A' => 'bg-danger-600 text-white border-danger-600'];
    @endphp

    @if ($options->isEmpty())
        <x-filament::section>
            <x-filament::empty-state icon="heroicon-o-clipboard-document-check" heading="Anda belum menjadi wali kelas"
                description="Absensi diisi oleh wali kelas. Minta admin menetapkan Anda sebagai wali kelas di menu Kelas." :contained="false" />
        </x-filament::section>
    @else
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
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-200">Tanggal</span>
                    <x-filament::input.wrapper class="mt-1">
                        <x-filament::input type="date" wire:model.live="date" max="{{ today()->toDateString() }}" />
                    </x-filament::input.wrapper>
                </label>
            </div>

            <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">
                {{ \Carbon\Carbon::parse($date)->translatedFormat('l, j F Y') }}:
                @if ($alreadySaved) <span class="font-medium text-success-600">sudah diisi</span> @else <span class="font-medium text-warning-600">belum diisi</span> @endif
            </p>

            @unless ($canEdit)
                <p class="mt-2 rounded-lg bg-gray-100 px-3 py-2 text-sm text-gray-700 dark:bg-white/5 dark:text-gray-200">
                    Hanya bisa dilihat. Guru dapat mengisi atau mengoreksi absensi paling lambat {{ \App\Models\Attendance::TEACHER_EDIT_DAYS }} hari ke belakang, dan tidak untuk tanggal yang akan datang.
                </p>
            @endunless

            <dl class="mt-4 grid grid-cols-4 gap-2 text-center">
                @foreach (\App\Models\Attendance::STATUSES as $code => $label)
                    <div class="rounded-lg border border-gray-200 py-2 dark:border-white/10">
                        <dd class="text-xl font-semibold tabular-nums">{{ $counts[$code] }}</dd>
                        <dt class="text-xs text-gray-500">{{ $label }}</dt>
                    </div>
                @endforeach
            </dl>
        </x-filament::section>

        <x-filament::section>
            @if ($students->isEmpty())
                <p class="text-sm text-gray-600 dark:text-gray-300">Belum ada siswa di kelas ini.</p>
            @else
                <div class="mb-3 flex items-center justify-between gap-3">
                    <p class="text-sm text-gray-600 dark:text-gray-300">Ketuk status untuk siswa yang tidak hadir.</p>
                    @if ($canEdit)
                        <x-filament::link tag="button" wire:click="markAllPresent" size="sm">Semua hadir</x-filament::link>
                    @endif
                </div>

                <ol class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($students as $student)
                        @php $current = $statuses[$student->id] ?? 'H'; @endphp
                        <li class="py-3" wire:key="s-{{ $student->id }}">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <p class="min-w-0 flex-1 font-medium">
                                    <span class="me-1 tabular-nums text-gray-400">{{ $loop->iteration }}.</span>
                                    {{ $student->name }}
                                </p>
                                <div class="flex gap-1.5" role="radiogroup" aria-label="Status {{ $student->name }}">
                                    @foreach (\App\Models\Attendance::STATUSES as $code => $label)
                                        <button type="button"
                                                wire:click="setStatus({{ $student->id }}, '{{ $code }}')"
                                                @disabled(! $canEdit)
                                                role="radio" aria-checked="{{ $current === $code ? 'true' : 'false' }}" title="{{ $label }}"
                                                @class([
                                                    'size-11 rounded-lg border text-sm font-semibold transition disabled:cursor-not-allowed',
                                                    $colors[$code] => $current === $code,
                                                    'border-gray-300 bg-white text-gray-600 hover:bg-gray-50 dark:border-white/10 dark:bg-white/5 dark:text-gray-300' => $current !== $code,
                                                ])>
                                            {{ $code }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            @if ($current !== 'H')
                                <x-filament::input.wrapper class="mt-2">
                                    <x-filament::input type="text" wire:model.blur="notes.{{ $student->id }}" maxlength="200"
                                        placeholder="Keterangan (opsional), mis. surat dokter" :disabled="! $canEdit" />
                                </x-filament::input.wrapper>
                            @endif
                        </li>
                    @endforeach
                </ol>

                @if ($canEdit)
                    <div class="sekolah-sticky-actions sticky bottom-0 -mx-6 -mb-6 mt-4 border-t border-gray-200 bg-white/95 px-6 py-3 backdrop-blur dark:border-white/10 dark:bg-gray-900/95">
                        <x-filament::button wire:click="save" size="lg" class="w-full sm:w-auto" icon="heroicon-o-check">
                            Simpan absensi
                        </x-filament::button>
                    </div>
                @endif
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
