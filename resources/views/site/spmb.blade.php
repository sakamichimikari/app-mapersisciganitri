<x-site.layout :title="$spmb ? 'SPMB '.$spmb->academic_year : 'Info SPMB'"
               description="Informasi Sistem Penerimaan Murid Baru (SPMB): jadwal, jalur, syarat, dan tautan pendaftaran resmi.">
    <x-site.page-heading :title="$spmb ? 'Penerimaan Murid Baru Tahun Ajaran '.$spmb->academic_year : 'Penerimaan Murid Baru'"
                         :intro="$spmb?->intro ?: 'Pendaftaran siswa kelas 1 dilakukan lewat portal SPMB resmi Dinas Pendidikan Kota Bandung. Halaman ini memuat ringkasan jadwal, jalur, dan persyaratan pendaftaran.'">
        @if ($spmb?->official_url)
            <div class="mt-6 flex flex-wrap items-center gap-4">
                <a href="{{ $spmb->official_url }}" target="_blank" rel="noopener"
                   class="inline-flex min-h-12 items-center rounded-md bg-merah px-5 font-semibold text-white shadow-sm hover:bg-merah-tua">
                    Buka Portal SPMB Resmi
                </a>
                <p class="text-sm text-tinta-pudar">Pendaftaran tidak dilakukan di website sekolah ini.</p>
            </div>
        @endif
    </x-site.page-heading>

    @if (! $spmb)
        <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
            <p class="text-lg">Informasi SPMB tahun ajaran berikutnya belum tersedia.</p>
            <p class="mt-2 text-tinta-pudar">Informasi akan diumumkan pada halaman ini. Untuk pertanyaan, silakan <a href="{{ route('kontak') }}" class="font-medium text-garis underline underline-offset-4">hubungi sekolah</a>.</p>
        </div>
    @else
        <div class="mx-auto grid max-w-6xl gap-12 px-4 py-12 sm:px-6 lg:grid-cols-[1fr_22rem]">
            <div class="max-w-2xl space-y-14">
                @if (filled($spmb->schedule))
                    <section>
                        <h2 class="text-2xl font-semibold">Jadwal</h2>
                        {{-- Tahapan memang berurutan, jadi diberi nomor. --}}
                        <ol class="mt-6 space-y-0">
                            @foreach ($spmb->schedule as $step)
                                <li class="relative flex gap-4 pb-6 last:pb-0">
                                    @unless ($loop->last)
                                        <span class="absolute left-4 top-9 h-[calc(100%-2.25rem)] w-px bg-garis-muda" aria-hidden="true"></span>
                                    @endunless
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full border-2 border-merah bg-white text-sm font-semibold text-merah">{{ $loop->iteration }}</span>
                                    <div class="pt-0.5">
                                        <p class="font-semibold">{{ $step['stage'] ?? '' }}</p>
                                        <p class="text-tinta-pudar">{{ $step['date_label'] ?? '' }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                @if (filled($spmb->paths))
                    <section>
                        <h2 class="text-2xl font-semibold">Jalur Pendaftaran</h2>
                        <div class="mt-5 overflow-x-auto">
                            <table class="w-full text-left">
                                <thead>
                                    <tr class="border-b-2 border-tinta/15 text-sm text-tinta-pudar">
                                        <th class="py-2 pr-4 font-medium">Jalur</th>
                                        <th class="py-2 pr-4 font-medium">Kuota</th>
                                        <th class="py-2 font-medium">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($spmb->paths as $path)
                                        <tr class="border-b border-garis-muda align-top">
                                            <td class="py-3 pr-4 font-semibold">{{ $path['name'] ?? '' }}</td>
                                            <td class="py-3 pr-4 tabular-nums">{{ $path['quota'] ?? '-' }}</td>
                                            <td class="py-3 text-tinta-pudar">{{ $path['note'] ?? '' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif

                @if ($spmb->requirements)
                    <section>
                        <h2 class="text-2xl font-semibold">Persyaratan</h2>
                        <div class="isi-artikel mt-4">{!! $spmb->requirements !!}</div>
                    </section>
                @endif

                @if (filled($spmb->faq))
                    <section>
                        <h2 class="text-2xl font-semibold">Pertanyaan Umum</h2>
                        <div class="mt-5 divide-y divide-garis-muda border-y border-garis-muda">
                            @foreach ($spmb->faq as $item)
                                <details class="group py-4">
                                    <summary class="flex cursor-pointer list-none items-start justify-between gap-4 font-semibold">
                                        {{ $item['question'] ?? '' }}
                                        <svg class="mt-0.5 size-5 shrink-0 text-garis transition-transform group-open:rotate-45" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z"/></svg>
                                    </summary>
                                    <p class="mt-3 whitespace-pre-line leading-relaxed text-tinta-pudar">{{ $item['answer'] ?? '' }}</p>
                                </details>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            <aside class="h-fit space-y-4 rounded-lg border border-garis-muda bg-white p-5 lg:sticky lg:top-24">
                @if ($spmb->quota)
                    <div>
                        <p class="text-sm text-tinta-pudar">Daya Tampung Kelas 1</p>
                        <p class="text-3xl font-semibold tabular-nums">{{ $spmb->quota }} siswa</p>
                    </div>
                @endif
                <div class="border-t border-garis-muda pt-4">
                    <p class="font-semibold">Informasi Lebih Lanjut</p>
                    <p class="mt-1 text-tinta-pudar">{{ $spmb->contact_note ?: 'Silakan hubungi sekolah pada jam layanan.' }}</p>
                    <a href="{{ route('kontak') }}" class="mt-3 inline-block font-medium text-garis underline decoration-2 underline-offset-4 hover:text-merah">Hubungi Sekolah</a>
                </div>
            </aside>
        </div>
    @endif
</x-site.layout>
