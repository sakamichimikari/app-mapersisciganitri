{{-- Logo madrasah: yang diunggah lewat panel, atau logo MA bawaan (public/images/logo-ma.png). --}}
<img src="{{ $school->logo ? \Illuminate\Support\Facades\Storage::disk('public')->url($school->logo) : asset('images/logo-ma.png') }}" alt="Logo {{ $school->name }}" {{ $attributes->merge(['class' => 'object-contain']) }}>
