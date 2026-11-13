#!/usr/bin/env bash
# Deploy pembaruan di server (shared hosting cPanel). Jalankan dari folder aplikasi:
#   bash scripts/deploy.sh
# Sebelumnya, unggah hasil build aset (public/build) dari komputer lokal (lihat 13-DEPLOY.md §9 di repo docs).
set -euo pipefail

PHP="${PHP_BIN:-php}"

echo "==> Mode pemeliharaan (pengunjung melihat halaman 'sedang diperbarui')"
$PHP artisan down --retry=60 || true

echo "==> Ambil kode terbaru"
git pull --ff-only

echo "==> Pasang dependensi PHP (tanpa paket development)"
composer install --no-dev --optimize-autoloader --no-interaction

echo "==> Migrasi database (pakai user database migrasi bila diatur)"
if [[ -n "${MIGRATE_DB_USERNAME:-}" ]]; then
    DB_USERNAME="$MIGRATE_DB_USERNAME" DB_PASSWORD="$MIGRATE_DB_PASSWORD" $PHP artisan migrate --force
else
    $PHP artisan migrate --force
fi
$PHP artisan db:seed --class=RoleSeeder --force

echo "==> Optimasi"
$PHP artisan optimize:clear
$PHP artisan optimize
$PHP artisan filament:optimize
$PHP artisan storage:link || true

echo "==> Selesai, aplikasi dibuka kembali"
$PHP artisan up
