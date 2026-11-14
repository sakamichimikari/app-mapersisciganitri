<x-filament-panels::page>
    @php
        $devices = $this->getDevices();
        $sessions = $this->getSessions();
    @endphp

    <x-filament::section
        heading="Sedang masuk di"
        description="Perangkat dan browser yang saat ini memakai akun Anda."
    >
        @if ($sessions->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Daftar sesi belum tersedia.
            </p>
        @else
            <ul class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($sessions as $session)
                    <li class="flex items-center gap-4 py-3">
                        <x-filament::icon
                            :icon="$session['mobile'] ? 'heroicon-o-device-phone-mobile' : 'heroicon-o-computer-desktop'"
                            class="h-6 w-6 shrink-0 text-gray-400"
                        />

                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-2 text-sm font-medium text-gray-950 dark:text-white">
                                {{ $session['label'] }}
                                @if ($session['current'])
                                    <x-filament::badge color="success" size="sm">Perangkat ini</x-filament::badge>
                                @endif
                            </p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                @if ($session['ip']) {{ $session['ip'] }} · @endif
                                aktif {{ $session['last_active'] }}
                            </p>
                        </div>

                        @unless ($session['current'])
                            {{ ($this->endSessionAction)(['session' => $session['key']]) }}
                        @endunless
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>

    <x-filament::section
        heading="Perangkat yang diingat"
        description="Di perangkat ini Anda tidak perlu memasukkan kode verifikasi setiap kali masuk."
    >
        @if ($devices->isEmpty())
            @php
                $rememberDays = app(\App\Auth\TrustedDevices::class)->durationDaysFor(\Filament\Facades\Filament::auth()->user());
            @endphp
            <x-filament::empty-state
                icon="heroicon-o-shield-check"
                :heading="$rememberDays > 0 ? 'Belum ada perangkat yang diingat' : 'Perangkat tidak bisa diingat untuk akun ini'"
                :description="$rememberDays > 0
                    ? 'Saat memasukkan kode verifikasi, centang “Ingat perangkat ini” di HP atau laptop pribadi Anda.'
                    : 'Demi keamanan, akun Super Admin selalu diminta kode verifikasi setiap kali masuk.'"
                :contained="false"
            />
        @else
            <ul class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($devices as $device)
                    <li class="flex items-center gap-4 py-3">
                        <x-filament::icon
                            :icon="$device['mobile'] ? 'heroicon-o-device-phone-mobile' : 'heroicon-o-computer-desktop'"
                            class="h-6 w-6 shrink-0 text-gray-400"
                        />

                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-950 dark:text-white">{{ $device['label'] }}</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                @if ($device['last_used']) Terakhir dipakai {{ $device['last_used'] }} · @endif
                                diingat sampai {{ $device['expires'] }}
                            </p>
                        </div>

                        {{ ($this->forgetDeviceAction)(['device' => $device['id']]) }}
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>

    <div>
        {{ $this->signOutEverywhereElseAction }}
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>
