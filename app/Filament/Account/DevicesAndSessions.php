<?php

namespace App\Filament\Account;

use App\Auth\TrustedDevices;
use App\Models\TrustedDevice;
use App\Models\User;
use App\Support\UserAgent;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * "Perangkat & sesi" (docs 04 §3 "Sesi saya"): perangkat yang diingat + sesi aktif,
 * masing-masing bisa dicabut. Dipakai di panel admin dan ortu (didaftarkan manual).
 */
class DevicesAndSessions extends Page
{
    protected static ?string $slug = 'perangkat-dan-sesi';

    protected static ?string $title = 'Perangkat & sesi';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.account.devices-and-sessions';

    public function getSubheading(): ?string
    {
        return 'Lihat di mana saja akun Anda sedang dipakai. Kalau ada yang tidak Anda kenali, keluarkan dan ganti password.';
    }

    /** @return Collection<int, array{id: int, label: string, mobile: bool, ip: ?string, last_used: ?string, expires: string}> */
    public function getDevices(): Collection
    {
        return $this->user()->trustedDevices()->active()->latest('last_used_at')->get()
            ->map(fn (TrustedDevice $device): array => [
                'id' => $device->id,
                'label' => UserAgent::describe($device->user_agent),
                'mobile' => UserAgent::isMobile($device->user_agent),
                'ip' => $device->ip_prefix,
                'last_used' => $device->last_used_at?->diffForHumans(),
                'expires' => $device->expires_at->translatedFormat('j F Y'),
            ]);
    }

    /** @return Collection<int, array{key: string, label: string, mobile: bool, ip: ?string, last_active: string, current: bool}> */
    public function getSessions(): Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        $trustedDevices = app(TrustedDevices::class);
        $currentId = session()->getId();

        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', $this->user()->getKey())
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn (object $row): array => [
                // Session ID tidak pernah dikirim ke browser; yang dipakai hanya hash-nya.
                'key' => hash('sha256', $row->id),
                'label' => UserAgent::describe($row->user_agent),
                'mobile' => UserAgent::isMobile($row->user_agent),
                'ip' => $row->ip_address ? $trustedDevices->ipPrefix($row->ip_address) : null,
                'last_active' => CarbonImmutable::createFromTimestamp($row->last_activity)->diffForHumans(),
                'current' => hash_equals($currentId, $row->id),
            ]);
    }

    public function forgetDeviceAction(): Action
    {
        return Action::make('forgetDevice')
            ->label('Lupakan')
            ->link()
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Lupakan perangkat ini?')
            ->modalDescription('Saat masuk lagi dari perangkat ini, Anda akan diminta kode verifikasi.')
            ->modalSubmitActionLabel('Ya, lupakan')
            ->action(function (array $arguments): void {
                $device = $this->user()->trustedDevices()->whereKey($arguments['device'] ?? null)->first();

                if ($device) {
                    app(TrustedDevices::class)->revoke($device);
                }

                Notification::make()->title('Perangkat sudah dilupakan')->success()->send();
            });
    }

    public function endSessionAction(): Action
    {
        return Action::make('endSession')
            ->label('Keluarkan')
            ->link()
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Keluarkan sesi ini?')
            ->modalDescription('Perangkat tersebut akan keluar dan harus masuk lagi.')
            ->modalSubmitActionLabel('Ya, keluarkan')
            ->action(function (array $arguments): void {
                $this->otherSessionIds()
                    ->filter(fn (string $id): bool => hash_equals(hash('sha256', $id), (string) ($arguments['session'] ?? '')))
                    ->each(fn (string $id) => DB::table(config('session.table', 'sessions'))->where('id', $id)->delete());

                // Putuskan juga cookie recaller lama yang masih beredar (SEC-05).
                $this->rotateRememberToken();

                Notification::make()->title('Sesi sudah dikeluarkan')->success()->send();
            });
    }

    public function signOutEverywhereElseAction(): Action
    {
        return Action::make('signOutEverywhereElse')
            ->label('Keluar dari semua perangkat lain')
            ->color('danger')
            ->outlined()
            ->requiresConfirmation()
            ->modalHeading('Keluar dari semua perangkat lain?')
            ->modalDescription('Semua perangkat selain yang sedang Anda pakai akan keluar, dan perangkat yang diingat akan dilupakan. Di perangkat itu Anda perlu memasukkan password dan kode verifikasi lagi.')
            ->modalSubmitActionLabel('Ya, keluarkan semua')
            ->action(function (): void {
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))->whereIn('id', $this->otherSessionIds())->delete();
                }

                app(TrustedDevices::class)->revokeAll($this->user());

                // Tanpa ini cookie recaller di perangkat lain langsung membuat sesi baru (SEC-05).
                $this->rotateRememberToken();

                Notification::make()->title('Semua perangkat lain sudah keluar')->success()->send();
            });
    }

    /** Ganti `remember_token` supaya cookie recaller yang sudah ada tidak berlaku lagi. */
    private function rotateRememberToken(): void
    {
        $user = $this->user();
        $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
    }

    /** @return Collection<int, string> */
    private function otherSessionIds(): Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', $this->user()->getKey())
            ->where('id', '!=', session()->getId())
            ->pluck('id');
    }

    private function user(): User
    {
        /** @var User */
        return Filament::auth()->user();
    }
}
