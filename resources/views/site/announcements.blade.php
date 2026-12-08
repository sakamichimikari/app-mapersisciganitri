<x-site.layout title="Pengumuman" description="Pengumuman resmi madrasah untuk orang tua dan siswa.">
    <x-site.page-heading title="Pengumuman" intro="Informasi resmi madrasah untuk orang tua/wali dan peserta didik." />

    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
        @forelse ($announcements as $announcement)
            <article @class([
                'border-l-4 py-1 pl-5',
                'mt-10' => ! $loop->first,
                'border-stabilo' => $announcement->is_important,
                'border-garis-muda' => ! $announcement->is_important,
            ])>
                <p class="text-sm text-tinta-pudar">
                    {{ $announcement->published_at->translatedFormat('l, j F Y') }}
                    @if ($announcement->is_important)
                        <span class="ml-2 rounded bg-stabilo-muda px-2 py-0.5 font-medium text-tinta">Penting</span>
                    @endif
                </p>
                <h2 class="mt-1 text-xl font-semibold leading-snug">{{ $announcement->title }}</h2>
                @if ($announcement->body)
                    <p class="mt-2 whitespace-pre-line leading-relaxed">{{ $announcement->body }}</p>
                @endif
            </article>
        @empty
            <p class="text-tinta-pudar">Belum ada pengumuman.</p>
        @endforelse

        <div class="mt-12">{{ $announcements->links() }}</div>
    </div>
</x-site.layout>
