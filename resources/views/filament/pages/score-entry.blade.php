<x-filament-panels::page>
    @php
        $classrooms = $this->classroomOptions();
        $subjects = $this->subjectOptions();
        $assessments = $this->assessments();
        $assessment = $this->assessment();
        $students = $this->students();
        $semester = \App\Models\Semester::current();
    @endphp

    @if ($classrooms->isEmpty())
        <x-filament::section>
            <x-filament::empty-state icon="heroicon-o-pencil-square" heading="Belum ada kelas yang Anda ajar"
                description="Minta admin menetapkan Anda sebagai wali kelas atau guru pengajar di menu Kelas." :contained="false" />
        </x-filament::section>
    @else
        <x-filament::section>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-200">Kelas</span>
                    <x-filament::input.wrapper class="mt-1">
                        <x-filament::input.select wire:model.live="classroomId">
                            @foreach ($classrooms as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </label>
                <label class="block">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-200">Mata pelajaran</span>
                    <x-filament::input.wrapper class="mt-1">
                        <x-filament::input.select wire:model.live="subjectId">
                            @foreach ($subjects as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </label>
            </div>
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">
                Semester {{ $semester?->label ?? 'belum diatur (atur di menu Tahun ajaran)' }}
            </p>
        </x-filament::section>

        <x-filament::section heading="Penilaian">
            <div class="flex flex-wrap items-end gap-3">
                @if ($assessments->isNotEmpty())
                    <label class="block min-w-64 flex-1">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-200">Pilih penilaian</span>
                        <x-filament::input.wrapper class="mt-1">
                            <x-filament::input.select wire:model.live="assessmentId">
                                @foreach ($assessments as $item)
                                    <option value="{{ $item->id }}">{{ $item->title }}{{ $item->date ? ' ('.$item->date->translatedFormat('j M').')' : '' }}{{ $item->isReleased() ? ', sudah dirilis' : '' }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </label>
                @endif
                {{ $this->createAssessmentAction }}
            </div>
            @if ($assessments->isEmpty())
                <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">Belum ada penilaian untuk mapel ini di semester berjalan. Tekan "Buat penilaian" untuk mulai.</p>
            @endif
        </x-filament::section>

        @if ($assessment)
            <x-filament::section>
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold">{{ $assessment->title }}</p>
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            {{ \App\Models\Assessment::TYPES[$assessment->type] ?? 'Penilaian' }}, nilai 0–{{ $assessment->max_score }}.
                            @if ($assessment->isReleased())
                                <x-filament::badge color="success" class="ms-1 inline-flex">Sudah dirilis {{ $assessment->released_at->translatedFormat('j M Y') }}</x-filament::badge>
                            @else
                                <x-filament::badge color="gray" class="ms-1 inline-flex">Belum dirilis</x-filament::badge>
                            @endif
                        </p>
                    </div>
                    {{ $this->releaseAction }}
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10">
                                <th class="py-2 pe-3 font-medium">No.</th>
                                <th class="py-2 pe-3 font-medium">Nama</th>
                                <th class="w-28 py-2 pe-3 font-medium">Nilai</th>
                                <th class="py-2 font-medium">Catatan (opsional)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($students as $student)
                                <tr class="border-b border-gray-100 dark:border-white/5" wire:key="row-{{ $student->id }}">
                                    <td class="py-2 pe-3 tabular-nums text-gray-400">{{ $loop->iteration }}</td>
                                    <td class="py-2 pe-3">{{ $student->name }}</td>
                                    <td class="py-2 pe-3">
                                        <x-filament::input.wrapper>
                                            <x-filament::input type="text" inputmode="decimal" wire:model="scores.{{ $student->id }}"
                                                aria-label="Nilai {{ $student->name }}" class="text-end tabular-nums" />
                                        </x-filament::input.wrapper>
                                    </td>
                                    <td class="py-2">
                                        <x-filament::input.wrapper>
                                            <x-filament::input type="text" wire:model="notes.{{ $student->id }}" maxlength="200" aria-label="Catatan {{ $student->name }}" />
                                        </x-filament::input.wrapper>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="sekolah-sticky-actions sticky bottom-0 -mx-6 -mb-6 mt-4 border-t border-gray-200 bg-white/95 px-6 py-3 backdrop-blur dark:border-white/10 dark:bg-gray-900/95">
                    <x-filament::button wire:click="save" icon="heroicon-o-check" class="w-full sm:w-auto">Simpan nilai</x-filament::button>
                </div>
            </x-filament::section>
        @endif
    @endif

    <x-filament-actions::modals />
</x-filament-panels::page>
