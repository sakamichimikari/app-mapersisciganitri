<footer class="site-footer mt-20 text-white">
    <div class="pita-ornamen" aria-hidden="true"></div>
    <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1.4fr_1fr_1fr]">
        <div>
            <div class="flex items-center gap-3">
                <x-site.logo class="size-12" />
                <p class="text-lg font-semibold leading-snug">{{ $school->name }}</p>
            </div>
            @if ($school->fullAddress())
                <p class="mt-4 max-w-sm leading-relaxed text-white/80">{{ $school->fullAddress() }}</p>
            @endif
            @if ($school->mapUrl())
                <a href="{{ $school->mapUrl() }}" target="_blank" rel="noopener" class="mt-3 inline-block font-medium text-white underline decoration-white/40 underline-offset-4 hover:decoration-white">
                    Lihat Lokasi di Peta
                </a>
            @endif
        </div>

        <div>
            <h2 class="font-semibold">Kontak</h2>
            <dl class="mt-3 space-y-2 text-white/80">
                @if ($school->phone)
                    <div><dt class="sr-only">Telepon</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $school->phone) }}" class="hover:text-white">{{ $school->phone }}</a></dd></div>
                @endif
                @if ($school->whatsappUrl())
                    <div><dt class="sr-only">WhatsApp</dt><dd><a href="{{ $school->whatsappUrl() }}" target="_blank" rel="noopener" class="hover:text-white">WhatsApp {{ $school->whatsapp }}</a></dd></div>
                @endif
                @if ($school->email)
                    <div><dt class="sr-only">Email</dt><dd><a href="mailto:{{ $school->email }}" class="break-all hover:text-white">{{ $school->email }}</a></dd></div>
                @endif
                @if ($school->school_hours)
                    <div><dt class="sr-only">Jam layanan</dt><dd>{{ $school->school_hours }}</dd></div>
                @endif
            </dl>
            @php
                $social = array_filter([
                    'Instagram' => $school->instagram_url,
                    'Facebook' => $school->facebook_url,
                    'YouTube' => $school->youtube_url,
                ]);
            @endphp
            @if ($social)
                <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-1">
                    @foreach ($social as $label => $url)
                        <li><a href="{{ $url }}" target="_blank" rel="noopener" class="font-medium underline decoration-white/40 underline-offset-4 hover:decoration-white">{{ $label }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div>
            <h2 class="font-semibold">Tautan</h2>
            <ul class="mt-3 space-y-2 text-white/80">
                <li><a href="{{ config('services.psb.url') }}" class="hover:text-white">Info SPMB</a></li>
                <li><a href="{{ route('pengumuman.index') }}" class="hover:text-white">Pengumuman</a></li>
                <li><a href="{{ route('unduhan.index') }}" class="hover:text-white">Unduhan Dokumen</a></li>
                <li><a href="{{ url('/ortu') }}" class="hover:text-white">Portal Orang Tua/Wali</a></li>
                <li><a href="{{ url('/admin') }}" class="hover:text-white">Masuk Guru & Staf</a></li>
                @if ($privacy = \App\Models\Page::published()->where('slug', 'kebijakan-privasi')->first())
                    <li><a href="{{ route('halaman.show', $privacy) }}" class="hover:text-white">Kebijakan Privasi</a></li>
                @endif
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10">
        <p class="mx-auto max-w-6xl px-4 py-5 text-sm text-white/60 sm:px-6">
            &copy; {{ now()->year }} {{ $school->name }}@if ($school->npsn). NPSN {{ $school->npsn }}@endif.
        </p>
    </div>
</footer>
