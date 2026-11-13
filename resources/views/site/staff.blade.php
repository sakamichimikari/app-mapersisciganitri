<x-site.layout title="Guru & Staf" :description="'Daftar pendidik dan tenaga kependidikan '.$school->name.'.'">
    <x-site.page-heading title="Pendidik dan Tenaga Kependidikan" :intro="'Daftar guru dan staf '.$school->name.'.'" />

    <div class="mx-auto max-w-6xl space-y-14 px-4 py-12 sm:px-6">
        @forelse (\App\Models\Staff::GROUPS as $key => $label)
            @if ($groups->has($key))
                <section>
                    <h2 class="text-2xl font-semibold">{{ $label }}</h2>
                    <ul class="mt-6 grid gap-x-6 gap-y-8 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($groups[$key] as $person)
                            <li class="flex items-start gap-4">
                                @if ($person->publicPhoto())
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($person->publicPhoto()) }}" alt="" loading="lazy"
                                         class="size-16 shrink-0 rounded-full object-cover">
                                @else
                                    <span class="inline-flex size-16 shrink-0 items-center justify-center rounded-full bg-garis-muda text-lg font-semibold text-garis" aria-hidden="true">{{ $person->initials() }}</span>
                                @endif
                                <div>
                                    <p class="font-semibold leading-snug">{{ $person->name }}</p>
                                    <p class="text-tinta-pudar">{{ $person->position }}</p>
                                    @if ($person->subject)
                                        <p class="text-sm text-tinta-pudar">Mengajar {{ $person->subject }}</p>
                                    @endif
                                    @if ($person->bio)
                                        <p class="mt-2 text-sm leading-relaxed">{{ $person->bio }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @empty
        @endforelse

        @if ($groups->isEmpty())
            <p class="text-tinta-pudar">Data pendidik dan tenaga kependidikan sedang dalam tahap pembaruan.</p>
        @endif
    </div>
</x-site.layout>
