<x-site.layout title="Ekstrakurikuler" :description="'Kegiatan ekstrakurikuler di '.$school->name.'.'">
    <x-site.page-heading title="Ekstrakurikuler" intro="Kegiatan pengembangan diri peserta didik di luar jam pelajaran." />

    <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6">
        @if ($activities->isEmpty())
            <p class="text-tinta-pudar">Informasi kegiatan ekstrakurikuler sedang dalam tahap pembaruan.</p>
        @else
            <div class="space-y-12">
                @foreach ($activities as $activity)
                    <section id="{{ $activity->slug }}" class="scroll-mt-24 border-b border-garis-muda pb-12 last:border-b-0 last:pb-0">
                        <div class="flex flex-col gap-6 sm:flex-row">
                            @if ($activity->image)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($activity->image) }}" alt="" loading="lazy"
                                     class="aspect-[4/3] w-full shrink-0 rounded-md object-cover sm:w-56">
                            @endif
                            <div class="min-w-0">
                                <h2 class="text-2xl font-semibold">{{ $activity->name }}</h2>
                                @if ($activity->schedule || $activity->coach)
                                    <dl class="mt-3 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-[auto_1fr]">
                                        @if ($activity->schedule)
                                            <dt class="text-tinta-pudar">Jadwal</dt><dd class="font-medium">{{ $activity->schedule }}</dd>
                                        @endif
                                        @if ($activity->coach)
                                            <dt class="text-tinta-pudar">Pembina</dt><dd class="font-medium">{{ $activity->coach }}</dd>
                                        @endif
                                    </dl>
                                @endif
                                @if ($activity->description)
                                    <div class="isi-artikel mt-4">{!! $activity->description !!}</div>
                                @endif
                            </div>
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
</x-site.layout>
