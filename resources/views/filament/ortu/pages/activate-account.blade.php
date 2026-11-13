<x-filament-panels::page.simple>
    @php $invitation = $this->invitation(); @endphp

    @if (! $invitation && $step !== 'done')
        <div class="space-y-3 text-center">
            <p class="font-medium">Tautan aktivasi tidak berlaku.</p>
            <p class="text-sm text-gray-600 dark:text-gray-300">Tautan mungkin sudah kedaluwarsa, sudah dipakai, atau terlalu banyak percobaan kode yang salah. Silakan minta undangan baru kepada wali kelas.</p>
        </div>
    @elseif ($step === 'code')
        <form wire:submit="checkCode" class="space-y-5">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Masukkan <strong>kode undangan</strong> yang dibagikan oleh wali kelas (8 huruf/angka, misalnya ABCD-1234).
            </p>
            <label class="block">
                <span class="text-sm font-medium">Kode undangan</span>
                <x-filament::input.wrapper class="mt-1" :valid="! $errors->has('code')">
                    <x-filament::input type="text" wire:model="code" autocomplete="off" autocapitalize="characters" maxlength="12" required />
                </x-filament::input.wrapper>
                @error('code') <span class="mt-1 block text-sm text-danger-600">{{ $message }}</span> @enderror
            </label>
            <x-filament::button type="submit" class="w-full">Lanjutkan</x-filament::button>
        </form>
    @elseif ($step === 'otp')
        <form wire:submit="checkOtp" class="space-y-5">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Kami telah mengirim kode verifikasi 6 angka ke <strong>{{ $this->maskedEmail() }}</strong>. Kode berlaku 5 menit.
            </p>
            <label class="block">
                <span class="text-sm font-medium">Kode verifikasi</span>
                <x-filament::input.wrapper class="mt-1" :valid="! $errors->has('otp')">
                    <x-filament::input type="text" wire:model="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required />
                </x-filament::input.wrapper>
                @error('otp') <span class="mt-1 block text-sm text-danger-600">{{ $message }}</span> @enderror
            </label>
            <x-filament::button type="submit" class="w-full">Verifikasi</x-filament::button>
            <x-filament::link tag="button" type="button" wire:click="sendOtp" size="sm">Kirim ulang kode</x-filament::link>
        </form>
    @elseif ($step === 'password')
        <form wire:submit="createAccount" class="space-y-5">
            <p class="text-sm text-gray-600 dark:text-gray-300">Email terverifikasi. Buat password untuk akun <strong>{{ $this->maskedEmail() }}</strong> (minimal 10 karakter).</p>
            <label class="block">
                <span class="text-sm font-medium">Password</span>
                <x-filament::input.wrapper class="mt-1" :valid="! $errors->has('password')">
                    <x-filament::input type="password" wire:model="password" autocomplete="new-password" required />
                </x-filament::input.wrapper>
                @error('password') <span class="mt-1 block text-sm text-danger-600">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="text-sm font-medium">Ulangi password</span>
                <x-filament::input.wrapper class="mt-1">
                    <x-filament::input type="password" wire:model="password_confirmation" autocomplete="new-password" required />
                </x-filament::input.wrapper>
            </label>
            <x-filament::button type="submit" class="w-full">Aktifkan akun</x-filament::button>
        </form>
    @else
        <div class="space-y-4 text-center">
            <p class="font-medium">Akun Bapak/Ibu sudah aktif.</p>
            <p class="text-sm text-gray-600 dark:text-gray-300">
                @if ($existingAccount)
                    Email ini sudah memiliki akun. Akses Portal Orang Tua telah ditambahkan ke akun tersebut. Silakan masuk dengan password yang biasa digunakan.
                @else
                    Silakan masuk menggunakan email dan password yang baru dibuat.
                @endif
            </p>
            <x-filament::button tag="a" href="{{ url('/ortu/login') }}" class="w-full">Masuk ke Portal Orang Tua</x-filament::button>
        </div>
    @endif
</x-filament-panels::page.simple>
