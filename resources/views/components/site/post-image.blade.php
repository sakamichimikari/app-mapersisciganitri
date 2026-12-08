@props(['post', 'sizes' => '(min-width: 768px) 50vw, 100vw'])

@if ($post->cover_image)
    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($post->cover_image) }}"
         alt="{{ $post->cover_alt ?: '' }}"
         loading="lazy" decoding="async" sizes="{{ $sizes }}"
         {{ $attributes->merge(['class' => 'aspect-video w-full rounded-md object-cover']) }}>
@else
    {{-- Tanpa foto: bidang netral berlogo madrasah (bukan foto stok). --}}
    <div {{ $attributes->merge(['class' => 'flex aspect-video w-full items-center justify-center rounded-md border border-garis-muda bg-kertas']) }} aria-hidden="true">
        <x-site.logo class="size-12 opacity-80" />
    </div>
@endif
