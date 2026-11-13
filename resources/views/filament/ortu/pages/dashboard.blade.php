<x-filament-panels::page>
    @php $children = $this->children(); @endphp

    @if ($children->isEmpty())
        <x-filament::section>
            <x-filament::empty-state icon="heroicon-o-user-group" heading="Belum ada data anak yang terhubung"
                description="Bila Bapak/Ibu merasa ini keliru, silakan hubungi wali kelas atau tata usaha sekolah." :contained="false" />
        </x-filament::section>
    @else
        <div class="grid gap-6 md:grid-cols-2">
            @foreach ($children as $child)
                <x-filament::section>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-lg font-semibold">{{ $child['student']->name }}</p>
                            <p class="text-sm text-gray-600 dark:text-gray-300">
                                {{ $child['classroom'] ? 'Kelas '.$child['classroom'] : 'Belum terdaftar di kelas' }}@if ($child['homeroom']), wali kelas {{ $child['homeroom'] }}@endif
                            </p>
                        </div>
                    </div>

                    <p class="mt-4 text-sm font-medium">Kehadiran {{ today()->translatedFormat('F Y') }}</p>
                    <dl class="mt-2 grid grid-cols-4 gap-2 text-center">
                        @foreach (\App\Models\Attendance::STATUSES as $code => $label)
                            <div class="rounded-lg border border-gray-200 py-2 dark:border-white/10">
                                <dd @class(['text-lg font-semibold tabular-nums', 'text-danger-600' => $code === 'A' && $child['attendance'][$code] > 0])>{{ $child['attendance'][$code] }}</dd>
                                <dt class="text-xs text-gray-500">{{ $label }}</dt>
                            </div>
                        @endforeach
                    </dl>

                    <p class="mt-4 text-sm text-gray-600 dark:text-gray-300">{{ $child['released'] }} nilai sudah dibagikan guru.</p>

                    <div class="mt-4">
                        <x-filament::button tag="a" :href="\App\Filament\Ortu\Pages\ChildDetail::getUrl(['student' => $child['student']->ulid])" icon="heroicon-o-arrow-right" icon-position="after">
                            Lihat detail
                        </x-filament::button>
                    </div>
                </x-filament::section>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
