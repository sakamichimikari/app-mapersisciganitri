<?php

namespace App\Console\Commands;

use App\Auth\LoginOtp;
use Illuminate\Console\Command;

/**
 * Melihat/mengubah saklar OTP login dari server (pemulihan bila OTP menyala tetapi email tidak terkirim,
 * sehingga Super Admin tidak bisa masuk). Perubahan dicatat di riwayat aktivitas dan semua Super Admin
 * diberi tahu, sama seperti dari panel.
 */
class LoginOtpCommand extends Command
{
    protected $signature = 'app:login-otp {state? : on, off, atau kosong untuk melihat status}';

    protected $description = 'Lihat atau ubah saklar kode verifikasi (OTP) email saat login';

    public function handle(LoginOtp $otp): int
    {
        $state = $this->argument('state');

        if ($state === null) {
            $this->info('OTP login saat ini: '.($otp->enabled() ? 'MENYALA' : 'MATI'));

            return self::SUCCESS;
        }

        if (! in_array($state, ['on', 'off'], true)) {
            $this->error('Gunakan "on" atau "off".');

            return self::INVALID;
        }

        $otp->set($state === 'on', null, 'cli');
        $this->info('OTP login sekarang: '.($otp->enabled() ? 'MENYALA' : 'MATI'));

        return self::SUCCESS;
    }
}
