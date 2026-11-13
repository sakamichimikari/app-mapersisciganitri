<x-site.layout :title="$event->title" :description="$event->whenLabel().($event->location ? ', '.$event->location : '')"
               :image="$event->cover_image ? \Illuminate\Support\Facades\Storage::disk('public')->url($event->cover_image) : null">
    <x-site.page-heading :title="$event->title" :back="['url' => route('agenda.index'), 'label' => 'Kembali ke Agenda']">
        <dl class="mt-6 grid gap-4 sm:grid-cols-2">
            <div class="flex items-start gap-3">
                <x-site.date-block :date="$event->starts_at" />
                <div>
                    <dt class="text-sm text-tinta-pudar">Waktu</dt>
                    <dd class="font-medium">{{ $event->whenLabel() }}</dd>
                </div>
            </div>
            @if ($event->location)
                <div>
                    <dt class="text-sm text-tinta-pudar">Tempat</dt>
                    <dd class="font-medium">{{ $event->location }}</dd>
                </div>
            @endif
        </dl>
    </x-site.page-heading>

    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        @if ($event->cover_image)
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($event->cover_image) }}" alt="" class="mb-8 aspect-video w-full rounded-lg object-cover">
        @endif
        @if ($event->description)
            <div class="isi-artikel">{!! $event->description !!}</div>
        @else
            <p class="text-tinta-pudar">Keterangan lengkap akan diumumkan kemudian.</p>
        @endif
    </div>
</x-site.layout>
