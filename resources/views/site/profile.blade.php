<x-site.layout title="Profil Madrasah" :description="$school->vision">
    <x-site.page-heading title="Profil Madrasah" :intro="$school->name" />

    <div class="mx-auto grid max-w-6xl gap-12 px-4 py-12 sm:px-6 lg:grid-cols-[1fr_20rem]">
        <div class="max-w-2xl space-y-12">
            @if ($school->vision)
                <section>
                    <h2 class="text-2xl font-semibold">Visi</h2>
                    <p class="mt-4 border-l-4 border-merah pl-5 text-xl leading-relaxed">{{ $school->vision }}</p>
                </section>
            @endif

            @if ($school->mission)
                <section>
                    <h2 class="text-2xl font-semibold">Misi</h2>
                    <div class="isi-artikel mt-4">{!! $school->mission !!}</div>
                </section>
            @endif

            @if ($school->history)
                <section>
                    <h2 class="text-2xl font-semibold">Sejarah Singkat</h2>
                    <div class="isi-artikel mt-4">{!! $school->history !!}</div>
                </section>
            @endif

            @if (! $school->vision && ! $school->mission && ! $school->history)
                <p class="text-tinta-pudar">Profil lengkap madrasah sedang dalam tahap pembaruan.</p>
            @endif
        </div>

        <aside class="space-y-8">
            <dl class="rounded-lg border border-garis-muda bg-white p-5">
                <h2 class="font-semibold">Data Madrasah</h2>
                @foreach ([
                    'Kepala Madrasah' => $school->headmaster_name,
                    'NPSN' => $school->npsn,
                    'Status' => $school->status,
                    'Akreditasi' => $school->accreditation,
                    'Berdiri' => $school->founded_year,
                    'Alamat' => $school->fullAddress(),
                ] as $label => $value)
                    @if (filled($value))
                        <div class="mt-3 border-t border-garis-muda pt-3">
                            <dt class="text-sm text-tinta-pudar">{{ $label }}</dt>
                            <dd class="mt-0.5 font-medium">{{ $value }}</dd>
                        </div>
                    @endif
                @endforeach
            </dl>

            @if ($pages->isNotEmpty())
                <nav aria-label="Halaman profil lainnya">
                    <h2 class="font-semibold">Halaman Terkait</h2>
                    <ul class="mt-3 space-y-2">
                        @foreach ($pages as $page)
                            <li><a href="{{ route('halaman.show', $page) }}" class="font-medium text-garis underline decoration-2 underline-offset-4 hover:text-merah">{{ $page->title }}</a></li>
                        @endforeach
                        <li><a href="{{ route('guru.index') }}" class="font-medium text-garis underline decoration-2 underline-offset-4 hover:text-merah">Guru & Staf</a></li>
                    </ul>
                </nav>
            @endif
        </aside>
    </div>
</x-site.layout>
