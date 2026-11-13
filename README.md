# app-sdn110pasirkaliki

Aplikasi website + sistem informasi **SDN 110 Pasirkaliki Komarabudi Kota Bandung**: website publik, panel admin & guru (`/admin`), dan portal orang tua (`/ortu`).

Dokumen perencanaan (PRD, desain, spesifikasi, security, roadmap) ada di repo terpisah **[docs-sdn110pasirkaliki](https://github.com/mughny18/docs-sdn110pasirkaliki)**. Baca `00-INDEX.md` di sana sebelum mulai.

## Stack
- PHP 8.2+ (produksi: 8.3), **Laravel 12**, **Filament v4** (dua panel: `admin`, `ortu`)
- Website publik: Blade + Tailwind (Vite)
- Produksi: shared hosting cPanel + MySQL/MariaDB, cron `schedule:run`, Cloudflare
- Dev lokal: SQLite

## Setup lokal
```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # Windows: type nul > database\database.sqlite
php artisan migrate
npm install && npm run build
php artisan serve                # http://127.0.0.1:8000/admin
```
Panduan lengkap (termasuk Windows/XAMPP dan masalah umum): **[HOW-TO-RUN.md](HOW-TO-RUN.md)**.

Ekstensi PHP wajib: `intl`, `zip`, `gd`, `pdo_sqlite`/`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `bcmath`.

Membuat user admin lokal: `php artisan make:filament-user`

## Perintah umum
| Tujuan | Perintah |
|--------|----------|
| Semua test | `php artisan test` |
| Satu test | `php artisan test --filter=NamaTest` |
| Format kode | `./vendor/bin/pint` |
| Jalankan dev (server + queue + vite) | `composer run dev` |

## Aturan data (wajib)
Repo ini **tidak boleh** berisi: `.env`, ekspor Dapodik, formulir email ortu, dump database, backup, atau file Excel/CSV berisi data siswa. `.gitignore` sudah memblokir `*.sql`, `*.zip`, `*.xlsx`, `*.xls`, `*.csv`. Untuk fixture test, pakai data sintetis dan tambahkan pengecualian secara eksplisit.

## Status & progres
Lihat `CHANGELOG.md` dan `11-PROGRESS.md` di repo docs. Kerangka awal (14 Nov 2026): Laravel + Filament + dua panel. Fase 1 (auth/MFA, RBAC, audit log, backup) belum dimulai; lihat `07-ROADMAP.md` di repo docs.
