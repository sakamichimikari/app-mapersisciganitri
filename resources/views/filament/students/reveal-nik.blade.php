<dl class="grid gap-4 sm:grid-cols-2">
    <div>
        <dt class="text-sm text-gray-500">NIK</dt>
        <dd class="mt-1 font-mono text-lg tracking-wide">{{ $student->nik ?: '-' }}</dd>
    </div>
    <div>
        <dt class="text-sm text-gray-500">Nomor Kartu Keluarga</dt>
        <dd class="mt-1 font-mono text-lg tracking-wide">{{ $student->family_card_number ?: '-' }}</dd>
    </div>
</dl>
