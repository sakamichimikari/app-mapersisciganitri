<x-site.layout title="Kontak" :description="'Alamat, telepon, dan email '.$school->name.'.'">
    <x-site.page-heading title="Kontak" :intro="'Informasi kontak dan layanan '.$school->name.'.'" />

    <div class="mx-auto grid max-w-6xl gap-12 px-4 py-12 sm:px-6 lg:grid-cols-[22rem_1fr]">
        <div class="space-y-8">
            @if ($school->fullAddress())
                <section>
                    <h2 class="font-semibold">Alamat</h2>
                    <p class="mt-2 leading-relaxed">{{ $school->fullAddress() }}</p>
                    @if ($school->mapUrl())
                        <a href="{{ $school->mapUrl() }}" target="_blank" rel="noopener" class="mt-2 inline-block font-medium text-garis underline decoration-2 underline-offset-4 hover:text-merah">Lihat Lokasi di Peta</a>
                    @endif
                </section>
            @endif

            <section>
                <h2 class="font-semibold">Telepon & Email</h2>
                <ul class="mt-2 space-y-2">
                    @if ($school->phone)
                        <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $school->phone) }}" class="font-medium hover:text-merah">{{ $school->phone }}</a></li>
                    @endif
                    @if ($school->whatsappUrl())
                        <li><a href="{{ $school->whatsappUrl() }}" target="_blank" rel="noopener" class="font-medium hover:text-merah">WhatsApp {{ $school->whatsapp }}</a></li>
                    @endif
                    @if ($school->email)
                        <li><a href="mailto:{{ $school->email }}" class="break-all font-medium hover:text-merah">{{ $school->email }}</a></li>
                    @endif
                </ul>
            </section>

            @if ($school->school_hours)
                <section>
                    <h2 class="font-semibold">Jam Layanan Tata Usaha</h2>
                    <p class="mt-2">{{ $school->school_hours }}</p>
                </section>
            @endif
        </div>

        <section class="rounded-lg border border-garis-muda bg-white p-5 sm:p-8">
            <h2 class="text-xl font-semibold">Formulir Pesan</h2>
            <p class="mt-1 text-tinta-pudar">Pesan akan dibalas melalui kontak yang Bapak/Ibu cantumkan dalam 1–2 hari kerja.</p>
            <livewire:contact-form />
        </section>
    </div>
</x-site.layout>
