<x-site.layout title="Agenda Madrasah" description="Jadwal kegiatan madrasah: ujian, libur, rapat orang tua, dan peringatan hari besar.">
    <x-site.page-heading title="Agenda Madrasah" intro="Jadwal kegiatan madrasah untuk peserta didik, orang tua/wali, dan warga madrasah.">
        <p class="mt-4"><a href="{{ route('pengumuman.index') }}" class="font-medium text-garis underline decoration-2 underline-offset-4 hover:text-merah">Lihat Pengumuman</a></p>
    </x-site.page-heading>

    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
        <h2 class="text-2xl font-semibold">Agenda Mendatang</h2>
        @if ($upcoming->isEmpty())
            <p class="mt-4 text-tinta-pudar">Belum ada agenda terjadwal.</p>
        @else
            @foreach ($upcoming->groupBy(fn ($e) => $e->starts_at->translatedFormat('F Y')) as $month => $items)
                <h3 class="mt-10 border-b border-garis-muda pb-2 font-semibold text-garis">{{ $month }}</h3>
                <ul class="mt-4 space-y-5">
                    @foreach ($items as $event)
                        <li>
                            <a href="{{ route('agenda.show', $event) }}" class="group flex gap-4">
                                <x-site.date-block :date="$event->starts_at" />
                                <span>
                                    <span class="block text-lg font-semibold leading-snug group-hover:text-merah">{{ $event->title }}</span>
                                    <span class="mt-0.5 block text-tinta-pudar">{{ $event->whenLabel() }}</span>
                                    @if ($event->location)
                                        <span class="block text-sm text-tinta-pudar">{{ $event->location }}</span>
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        @endif

        @if ($past->isNotEmpty())
            <details class="mt-16 rounded-lg border border-garis-muda bg-white p-5">
                <summary class="cursor-pointer font-semibold">Agenda yang Telah Berlalu</summary>
                <ul class="mt-4 divide-y divide-garis-muda">
                    @foreach ($past as $event)
                        <li class="py-3">
                            <a href="{{ route('agenda.show', $event) }}" class="hover:text-merah">
                                <span class="block font-medium">{{ $event->title }}</span>
                                <span class="text-sm text-tinta-pudar">{{ $event->starts_at->translatedFormat('j F Y') }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>
</x-site.layout>
