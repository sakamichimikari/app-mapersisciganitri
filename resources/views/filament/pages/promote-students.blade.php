<x-filament-panels::page>
    @php
        $plan = $this->plan();
        $summary = $this->summary();
    @endphp

    @if ($result)
        <x-filament::section>
            <x-slot name="heading">Hasil kenaikan kelas</x-slot>
            <ul class="space-y-1 text-sm text-gray-700 dark:text-gray-200">
                <li>{{ $result['promoted'] }} siswa naik kelas</li>
                <li>{{ $result['stayed'] }} siswa tidak naik kelas</li>
                <li>{{ $result['graduated'] }} siswa lulus</li>
                <li>{{ $result['classrooms'] }} rombel baru dibuat</li>
                @if ($result['skipped'] > 0)
                    <li>{{ $result['skipped'] }} siswa dilewati karena sudah punya kelas di tahun tujuan</li>
                @endif
            </ul>
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">
                Langkah berikutnya: tetapkan wali kelas dan guru pengajar di menu Kelas, lalu impor siswa baru kelas 1.
                Akses portal orang tua siswa yang lulus berakhir otomatis {{ \App\Academic\Promotion::ALUMNI_GRACE_DAYS }} hari setelah kelulusan.
            </p>
        </x-filament::section>
    @endif

    <x-filament::section>
        <x-slot name="heading">1. Pilih tahun ajaran</x-slot>
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-200">Dari tahun ajaran</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input.select wire:model.live="fromYearId">
                        @foreach ($this->yearOptions() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
            <label class="block">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-200">Ke tahun ajaran</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input type="text" wire:model.blur="toYearName" placeholder="2027/2028" inputmode="numeric" />
                </x-filament::input.wrapper>
            </label>
        </div>
        <label class="mt-4 flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
            <x-filament::input.checkbox wire:model="activate" />
            Jadikan tahun ajaran aktif setelah selesai (semester 1)
        </label>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">2. Tandai siswa yang tidak naik kelas</x-slot>
        <x-slot name="description">Siswa lain otomatis naik satu tingkat. Siswa kelas 6 yang tidak ditandai menjadi lulus.</x-slot>

        @if ($plan->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-300">Tahun ajaran ini belum punya kelas.</p>
        @else
            <div class="space-y-3">
                @foreach ($plan as $item)
                    <details class="rounded-lg border border-gray-200 dark:border-white/10" wire:key="plan-{{ $item['classroom']->id }}">
                        <summary class="flex cursor-pointer items-center justify-between gap-3 px-4 py-3 text-sm">
                            <span class="font-medium text-gray-900 dark:text-white">
                                Kelas {{ $item['classroom']->name }}
                                <span class="font-normal text-gray-500">ke {{ $item['target'] ? 'Kelas '.$item['target'] : 'Lulus' }}</span>
                            </span>
                            <span class="text-gray-500">{{ $item['students']->count() }} siswa</span>
                        </summary>
                        <ul class="divide-y divide-gray-100 border-t border-gray-200 dark:divide-white/5 dark:border-white/10">
                            @forelse ($item['students'] as $student)
                                <li class="flex items-center justify-between gap-3 px-4 py-2 text-sm" wire:key="s-{{ $student->id }}">
                                    <span class="text-gray-800 dark:text-gray-100">{{ $student->name }}</span>
                                    <label class="flex shrink-0 items-center gap-2 text-gray-600 dark:text-gray-300">
                                        <x-filament::input.checkbox wire:model.live="stay.{{ $student->id }}" />
                                        Tidak naik
                                    </label>
                                </li>
                            @empty
                                <li class="px-4 py-2 text-sm text-gray-500">Tidak ada siswa aktif.</li>
                            @endforelse
                        </ul>
                    </details>
                @endforeach
            </div>
        @endif
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">3. Jalankan</x-slot>
        <p class="text-sm text-gray-700 dark:text-gray-200">
            {{ $summary['promoted'] }} naik kelas, {{ $summary['stayed'] }} tidak naik, {{ $summary['graduated'] }} lulus.
        </p>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
            Data tahun ajaran lama tetap tersimpan (absensi, nilai, dan riwayat kelas tidak dihapus). Wali kelas dan guru pengajar tahun baru diatur setelahnya.
        </p>
        <div class="sekolah-sticky-actions mt-4">
            {{ $this->runAction }}
        </div>
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-panels::page>
