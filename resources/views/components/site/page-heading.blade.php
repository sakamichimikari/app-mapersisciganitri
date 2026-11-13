@props(['title', 'intro' => null, 'back' => null])

<div class="border-b border-garis-muda bg-white">
    <div class="mx-auto max-w-6xl px-4 pb-8 pt-10 sm:px-6 sm:pt-14">
        @if ($back)
            <a href="{{ $back['url'] }}" class="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-garis hover:text-merah">
                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 0 1-.02 1.06L8.832 10l3.938 3.71a.75.75 0 1 1-1.04 1.08l-4.5-4.25a.75.75 0 0 1 0-1.08l4.5-4.25a.75.75 0 0 1 1.06.02Z" clip-rule="evenodd"/></svg>
                {{ $back['label'] }}
            </a>
        @endif
        <h1 class="max-w-3xl text-3xl font-semibold leading-tight tracking-tight text-balance sm:text-4xl">{{ $title }}</h1>
        @if ($intro)
            <p class="mt-3 max-w-2xl text-lg leading-relaxed text-tinta-pudar">{{ $intro }}</p>
        @endif
        {{ $slot }}
    </div>
</div>
