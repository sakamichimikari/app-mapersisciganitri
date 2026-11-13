<?php

namespace App\Filament\Pages;

use App\Backup\OffsiteBackup;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Spatie\Backup\BackupDestination\Backup;
use Spatie\Backup\BackupDestination\BackupDestination;
use Throwable;
use UnitEnum;

/**
 * Status backup untuk operator (docs 02 §5 "mengecek status backup"): backup lokal di server dan
 * salinan di Google Drive. Hanya tampilan; backup dijalankan oleh jadwal otomatis.
 */
class BackupStatus extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Status backup';

    protected static ?string $title = 'Status backup';

    protected static ?string $slug = 'status-backup';

    protected string $view = 'filament.pages.backup-status';

    public static function canAccess(): bool
    {
        return (bool) Filament::auth()->user()?->can('View:BackupStatus');
    }

    /** @return Collection<int, array{date: CarbonImmutable, size: string}> */
    public function localBackups(): Collection
    {
        try {
            $backups = BackupDestination::create('backups', (string) config('backup.backup.name'))->backups();
        } catch (Throwable) {
            return collect();
        }

        return $backups->take(10)->map(fn (Backup $backup) => [
            'date' => CarbonImmutable::instance($backup->date()),
            'size' => self::bytes($backup->sizeInBytes()),
        ])->values();
    }

    public function newestIsRecent(): bool
    {
        $newest = $this->localBackups()->first();

        return $newest !== null && $newest['date']->gt(now()->subHours(26));
    }

    public function offsite(): OffsiteBackup
    {
        return app(OffsiteBackup::class);
    }

    public function encrypted(): bool
    {
        return filled(config('backup.backup.password'));
    }

    private static function bytes(float $bytes): string
    {
        return $bytes >= 1048576
            ? str_replace('.', ',', (string) round($bytes / 1048576, 1)).' MB'
            : max(1, (int) round($bytes / 1024)).' KB';
    }
}
