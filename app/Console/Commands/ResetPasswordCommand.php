<?php

namespace App\Console\Commands;

use App\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Pemulihan dari server bila admin lupa password dan email reset tidak bisa diterima.
 * Password diketik tersembunyi (tidak tampil di layar maupun riwayat perintah), memakai aturan
 * password yang sama dengan panel, membuka kunci akun, dan dicatat di riwayat aktivitas.
 */
class ResetPasswordCommand extends Command
{
    protected $signature = 'app:reset-password {email : Email akun yang passwordnya diganti}';

    protected $description = 'Atur ulang password sebuah akun (password diketik tersembunyi)';

    public function handle(AuditLogger $audit): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('Akun dengan email itu tidak ditemukan.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password baru (tidak terlihat saat diketik)');
        $confirm = (string) $this->secret('Ulangi password baru');

        $validator = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirm],
            ['password' => ['required', 'confirmed', Password::defaults()]],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user->forceFill(['password' => $password, 'locked_until' => null])->save();
        $audit->record('auth.password_reset_cli', $user);

        $this->info('Password untuk '.$user->email.' sudah diganti. Silakan login di /admin.');

        return self::SUCCESS;
    }
}
