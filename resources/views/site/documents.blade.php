<x-site.layout title="Unduhan" :description="'Dokumen dan formulir '.$school->name.' yang dapat diunduh.'">
    <x-site.page-heading title="Unduhan Dokumen" intro="Dokumen, formulir, dan informasi resmi madrasah yang dapat diunduh." />

    <div class="mx-auto max-w-4xl space-y-12 px-4 py-12 sm:px-6">
        @forelse (\App\Models\Document::CATEGORIES as $key => $label)
            @if ($groups->has($key))
                <section>
                    <h2 class="text-2xl font-semibold">{{ $label }}</h2>
                    <ul class="mt-4 divide-y divide-garis-muda border-y border-garis-muda">
                        @foreach ($groups[$key] as $document)
                            <li class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <p class="font-semibold leading-snug">{{ $document->title }}</p>
                                    @if ($document->description)
                                        <p class="mt-0.5 text-sm text-tinta-pudar">{{ $document->description }}</p>
                                    @endif
                                    <p class="mt-0.5 text-sm text-tinta-pudar">
                                        {{ $document->extension() }}@if ($size = $document->sizeLabel()), {{ $size }}@endif.
                                        Diperbarui {{ $document->updated_at->translatedFormat('j F Y') }}.
                                    </p>
                                </div>
                                <a href="{{ route('unduhan.download', $document) }}" rel="nofollow"
                                   class="inline-flex shrink-0 items-center justify-center gap-2 rounded-md border border-garis px-4 py-2 font-medium text-garis hover:border-merah hover:text-merah">
                                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.614L6.295 8.235a.75.75 0 1 0-1.09 1.03l4.25 4.5a.75.75 0 0 0 1.09 0l4.25-4.5a.75.75 0 0 0-1.09-1.03l-2.955 3.129V2.75Z"/><path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z"/></svg>
                                    Unduh<span class="sr-only"> {{ $document->title }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @empty
        @endforelse

        @if ($groups->isEmpty())
            <p class="text-tinta-pudar">Belum ada dokumen yang dapat diunduh.</p>
        @endif
    </div>
</x-site.layout>
