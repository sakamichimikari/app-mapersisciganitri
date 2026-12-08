<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Support\WebsiteMaintenance;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Saklar mode perawatan website publik (App\Support\WebsiteMaintenance). Hanya Super Admin dan Admin
 * Konten (dicek lewat role). Tombol "Pratinjau web" membuka website apa adanya untuk staf.
 */
class WebsiteMaintenanceSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 90;

    protected static ?string $navigationLabel = 'Mode perawatan web';

    protected static ?string $title = 'Mode perawatan web';

    protected static ?string $slug = 'mode-perawatan-web';

    protected string $view = 'filament.pages.website-maintenance';

    public static function canAccess(): bool
    {
        return WebsiteMaintenance::canManage(Filament::auth()->user());
    }

    public static function getNavigationBadge(): ?string
    {
        return app(WebsiteMaintenance::class)->active() ? 'Menyala' : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    /** @return array{active: bool, message: string, until: ?string} */
    public function state(): array
    {
        return app(WebsiteMaintenance::class)->state();
    }

    public function lastChangeText(): ?string
    {
        $change = app(WebsiteMaintenance::class)->lastChange();

        if ($change === null) {
            return null;
        }

        return 'Terakhir diubah '.$change->updated_at->translatedFormat('l, j F Y H.i')
            .' oleh '.($change->updater?->name ?? 'pengelola server').'.';
    }

    public function previewAction(): Action
    {
        return Action::make('preview')
            ->label('Pratinjau web')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->url(route('pratinjau.mulai'))
            ->openUrlInNewTab();
    }

    public function enableAction(): Action
    {
        return $this->messageAction('enable', true)
            ->label('Nyalakan mode perawatan')
            ->icon(Heroicon::OutlinedWrenchScrewdriver)
            ->color('warning')
            ->modalHeading('Nyalakan mode perawatan?')
            ->modalDescription('Pengunjung akan melihat halaman "Website Sedang Diperbarui" yang tetap memuat tombol Info SPMB. Staf tetap bisa melihat website lewat tombol "Pratinjau web".')
            ->modalSubmitActionLabel('Ya, nyalakan');
    }

    public function editMessageAction(): Action
    {
        return $this->messageAction('editMessage', true)
            ->label('Ubah pesan')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('gray')
            ->modalHeading('Ubah pesan untuk pengunjung')
            ->modalSubmitActionLabel('Simpan');
    }

    public function disableAction(): Action
    {
        return Action::make('disable')
            ->label('Matikan mode perawatan')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Matikan mode perawatan?')
            ->modalDescription('Website akan kembali tampil normal untuk semua pengunjung.')
            ->modalSubmitActionLabel('Ya, tampilkan website')
            ->action(function (): void {
                $state = $this->state();
                $this->apply(false, $state['message'] === WebsiteMaintenance::DEFAULT_MESSAGE ? null : $state['message'], $state['until']);
            });
    }

    private function messageAction(string $name, bool $active): Action
    {
        return Action::make($name)
            ->fillForm(function (): array {
                $state = $this->state();

                return ['message' => $state['message'], 'until' => $state['until']];
            })
            ->schema([
                Textarea::make('message')
                    ->label('Pesan untuk pengunjung')
                    ->rows(4)
                    ->maxLength(500)
                    ->required(),
                TextInput::make('until')
                    ->label('Perkiraan selesai (boleh dikosongkan)')
                    ->placeholder('Contoh: Senin, 14 Desember 2026 pukul 08.00')
                    ->maxLength(100),
            ])
            ->action(fn (array $data) => $this->apply($active, $data['message'] ?? null, $data['until'] ?? null));
    }

    /** Bukan method publik: Livewire bisa memanggil method publik langsung dari browser. */
    protected function apply(bool $active, ?string $message, ?string $until): void
    {
        abort_unless(static::canAccess(), 403);

        /** @var User $user */
        $user = Filament::auth()->user();
        app(WebsiteMaintenance::class)->set($active, $message, $until, $user);

        Notification::make()
            ->title($active ? 'Mode perawatan menyala' : 'Mode perawatan dimatikan')
            ->body($active ? 'Pengunjung sekarang melihat halaman pemberitahuan. Gunakan "Pratinjau web" untuk melihat website.' : 'Website kembali tampil normal untuk semua pengunjung.')
            ->{$active ? 'warning' : 'success'}()
            ->send();
    }
}
