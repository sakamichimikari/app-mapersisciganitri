<x-filament-panels::page>
    @php($enabled = $this->otpEnabled())

    <x-filament::section>
        <x-slot name="heading">Kode verifikasi (OTP) saat login</x-slot>
        <x-slot name="description">Satu pengaturan untuk semua akun di panel staf dan portal orang tua, termasuk Super Admin.</x-slot>

        <div class="space-y-4 text-sm">
            <div class="flex items-start gap-3">
                <x-filament::badge :color="$enabled ? 'success' : 'danger'">{{ $enabled ? 'Menyala' : 'Mati' }}</x-filament::badge>
                <p class="text-gray-700 dark:text-gray-200">
                    @if ($enabled)
                        Setelah memasukkan password, setiap akun harus memasukkan kode 6 angka yang dikirim ke emailnya.
                    @else
                        Akun cukup memakai password untuk masuk. Kalau password seseorang diketahui orang lain, data siswa bisa dibuka.
                        Nyalakan sebelum data siswa asli dimasukkan.
                    @endif
                </p>
            </div>

            @if ($text = $this->lastChangeText())
                <p class="text-gray-500">{{ $text }}</p>
            @endif

            <ul class="list-disc space-y-1 ps-5 text-gray-600 dark:text-gray-300">
                <li>Guru atau orang tua yang sudah memasang aplikasi authenticator sendiri tetap diminta kodenya.</li>
                <li>Mengubah pengaturan ini meminta konfirmasi identitas, dan semua Super Admin diberi tahu lewat email.</li>
                <li>Kalau OTP menyala tetapi email tidak terkirim sehingga tidak ada yang bisa masuk, pengelola server bisa mematikannya dengan perintah <code>php artisan app:login-otp off</code>.</li>
            </ul>

            <div>{{ $enabled ? $this->disableOtpAction : $this->enableOtpAction }}</div>
        </div>
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-panels::page>
