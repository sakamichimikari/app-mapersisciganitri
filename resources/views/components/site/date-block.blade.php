@props(['date'])

{{-- Tanggal seperti sobekan kalender meja: bulan di pita merah, angka besar di bawahnya. --}}
<time datetime="{{ $date->toDateString() }}" {{ $attributes->merge(['class' => 'flex w-14 shrink-0 flex-col overflow-hidden rounded-md border border-garis-muda bg-white text-center shadow-[0_1px_0_var(--color-garis-muda)]']) }}>
    <span class="bg-merah py-0.5 text-[0.7rem] font-semibold text-white">{{ $date->translatedFormat('M') }}</span>
    <span class="py-1 text-xl font-bold leading-none tabular-nums">{{ $date->format('j') }}</span>
</time>
