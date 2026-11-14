@php
    $school = \App\Models\SchoolProfile::current();
    $logoUrl = $school->logo ? \Illuminate\Support\Facades\Storage::disk('public')->url($school->logo) : null;
@endphp

<div class="flex items-center gap-3">
    @if ($logoUrl)
        <img src="{{ $logoUrl }}" alt="Logo {{ $school->name }}" class="h-9 w-auto object-contain">
    @else
        <span class="inline-flex size-9 items-center justify-center rounded-full bg-merah text-sm font-bold text-white ring-2 ring-merah-muda" aria-hidden="true">110</span>
    @endif
    <span class="text-base font-semibold tracking-tight text-gray-950 dark:text-white">
        {{ \Illuminate\Support\Str::upper($school->name ?: config('app.name')) }}
    </span>
</div>
