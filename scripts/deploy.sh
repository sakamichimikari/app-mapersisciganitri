#!/usr/bin/env bash
# Deploy pembaruan di server (shared hosting cPanel). Jalankan dari folder aplikasi:
#   MIGRATE_DB_USERNAME=akun_migrate MIGRATE_DB_PASSWORD='...' bash scripts/deploy.sh
# Sebelumnya, unggah hasil build aset (public/build) dari komputer lokal (lihat 13-DEPLOY.md §9 di repo docs).
set -euo pipefail

PHP="${PHP_BIN:-php}"

# Migrasi wajib memakai user database khusus migrasi (akun aplikasi hanya punya hak DML, 08 §4.1).
: "${MIGRATE_DB_USERNAME:?Isi MIGRATE_DB_USERNAME (user database untuk migrasi)}"
: "${MIGRATE_DB_PASSWORD:?Isi MIGRATE_DB_PASSWORD}"

echo "==> Periksa konfigurasi produksi (sebelum situs dimatikan)"
$PHP artisan app:preflight

echo "==> Mode pemeliharaan (pengunjung melihat halaman 'sedang diperbarui')"
$PHP artisan down --retry=60 || true
# Bila ada langkah yang gagal, situs SENGAJA tetap dalam mode pemeliharaan (database bisa setengah
# termigrasi). Perbaiki atau rollback dulu (13-DEPLOY §16), baru buka dengan: php artisan up
trap 'echo "GAGAL di baris $LINENO. Situs masih mode pemeliharaan. Lihat 13-DEPLOY §16, lalu jalankan: php artisan up" >&2' ERR

echo "==> Ambil kode terbaru"
git pull --ff-only

echo "==> Pasang dependensi PHP (tanpa paket development)"
composer install --no-dev --optimize-autoloader --no-interaction

# Hapus cache konfigurasi DULU: bila config ter-cache, .env dan variabel lingkungan di bawah
# diabaikan sehingga migrasi berjalan dengan akun aplikasi (SEC-29).
$PHP artisan optimize:clear

echo "==> Migrasi database dengan user migrasi"
DB_USERNAME="$MIGRATE_DB_USERNAME" DB_PASSWORD="$MIGRATE_DB_PASSWORD" $PHP artisan migrate --force
DB_USERNAME="$MIGRATE_DB_USERNAME" DB_PASSWORD="$MIGRATE_DB_PASSWORD" $PHP artisan db:seed --class=RoleSeeder --force

echo "==> Optimasi"
$PHP artisan optimize
$PHP artisan filament:optimize
$PHP artisan storage:link || true

echo "==> Periksa ulang konfigurasi produksi dengan kode baru"
$PHP artisan app:preflight

echo "==> Selesai, aplikasi dibuka kembali"
$PHP artisan up
