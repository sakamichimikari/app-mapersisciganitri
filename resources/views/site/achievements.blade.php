<x-site.layout title="Prestasi" :description="'Prestasi peserta didik dan '.$school->name.'.'">
    <x-site.page-heading title="Prestasi" :intro="'Kejuaraan dan penghargaan yang diraih peserta didik, pendidik, dan '.$school->name.'.'" />

    <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6">
        <nav aria-label="Saring berdasarkan tingkat" class="mb-8">
            <ul class="flex flex-wrap gap-2 text-sm">
                @foreach (['' => 'Semua Tingkat'] + \App\Models\Achievement::LEVELS as $key => $label)
                    @php $active = (string) request('tingkat') === (string) $key; @endphp
                    <li>
                        <a href="{{ $key ? route('prestasi.index', ['tingkat' => $key]) : route('prestasi.index') }}"
                           @class([
                               'inline-block rounded-md border px-3 py-1.5',
                               'border-merah bg-merah-muda font-semibold text-merah' => $active,
                               'border-garis-muda hover:border-garis' => ! $active,
                           ])
                           @if ($active) aria-current="page" @endif>{{ str_replace('Tingkat ', '', $label) }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        @if ($achievements->isEmpty())
            <p class="text-tinta-pudar">Belum ada prestasi yang dipublikasikan.</p>
        @else
            <ul class="divide-y divide-garis-muda border-y border-garis-muda">
                @foreach ($achievements as $item)
                    <li class="flex flex-col gap-4 py-6 sm:flex-row">
                        @if ($item->image)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image) }}" alt="" loading="lazy"
                                 class="aspect-[4/3] w-full shrink-0 rounded-md object-cover sm:w-48">
                        @endif
                        <div>
                            <p class="text-sm font-medium text-garis">{{ $item->levelLabel() }}, {{ $item->achieved_on->translatedFormat('j F Y') }}</p>
                            <h2 class="mt-1 text-lg font-semibold leading-snug">{{ $item->title }}</h2>
                            @if ($item->achiever)
                                <p class="text-tinta-pudar">{{ $item->achiever }}</p>
                            @endif
                            @if ($item->organizer)
                                <p class="text-sm text-tinta-pudar">Penyelenggara: {{ $item->organizer }}</p>
                            @endif
                            @if ($item->description)
                                <p class="mt-2 leading-relaxed">{{ $item->description }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="mt-10">{{ $achievements->links() }}</div>
        @endif
    </div>
</x-site.layout>
