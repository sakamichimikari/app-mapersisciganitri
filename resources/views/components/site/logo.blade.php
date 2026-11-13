{{-- Logo sekolah bila sudah diunggah; sementara itu lencana merah bertuliskan nomor sekolah. --}}
@if ($school->logo)
    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($school->logo) }}" alt="Logo {{ $school->name }}" {{ $attributes->merge(['class' => 'object-contain']) }}>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center justify-center rounded-full bg-merah text-white ring-4 ring-merah-muda']) }} aria-hidden="true">
        <span class="text-[0.95rem] font-bold tracking-tight">110</span>
    </span>
@endif
