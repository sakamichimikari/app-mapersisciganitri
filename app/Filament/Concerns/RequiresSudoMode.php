<?php

namespace App\Filament\Concerns;

use App\Auth\SudoMode;
use App\Filament\Account\ConfirmIdentity;
use Filament\Support\Exceptions\Halt;

/**
 * Untuk halaman Filament yang seluruhnya sensitif (mis. ubah role & izin).
 * - Saat dibuka tanpa konfirmasi → diarahkan ke halaman "Konfirmasi identitas".
 * - Saat menyimpan dan 10 menitnya sudah habis → simpan dibatalkan + diminta konfirmasi.
 * Panggil `$this->ensureSudoMode()` dari hook `beforeSave()` / `beforeCreate()`.
 */
trait RequiresSudoMode
{
    public function mountRequiresSudoMode(): void
    {
        if (! app(SudoMode::class)->isActive()) {
            $this->redirect(ConfirmIdentity::getUrl(['back' => request()->fullUrl()]));
        }
    }

    protected function ensureSudoMode(): void
    {
        if (app(SudoMode::class)->isActive()) {
            return;
        }

        SudoMode::notifyConfirmationNeeded((string) request()->header('Referer'));

        throw new Halt;
    }
}
