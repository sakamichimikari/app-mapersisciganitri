<?php

namespace App\Console\Commands;

use App\Support\ProductionPreflight;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/** Periksa konfigurasi produksi (SEC-28). Gagal (exit 1) bila ada masalah, supaya skrip deploy berhenti. */
class Preflight extends Command
{
    protected $signature = 'app:preflight';

    protected $description = 'Periksa konfigurasi keamanan produksi (debug, cookie Secure, mailer, kunci, backup)';

    public function handle(ProductionPreflight $preflight): int
    {
        if (! app()->isProduction()) {
            $this->info('Lingkungan bukan production (APP_ENV='.app()->environment().'): pemeriksaan dilewati.');

            return self::SUCCESS;
        }

        foreach ($preflight->warnings() as $warning) {
            $this->warn('PERINGATAN: '.$warning);
            Log::warning('Preflight: '.$warning);
        }

        $problems = $preflight->problems();

        if ($problems === []) {
            $this->info('Preflight lulus: konfigurasi produksi aman.');

            return self::SUCCESS;
        }

        $this->error(count($problems).' masalah konfigurasi produksi:');
        foreach ($problems as $problem) {
            $this->line(' - '.$problem);
        }

        return self::FAILURE;
    }
}
