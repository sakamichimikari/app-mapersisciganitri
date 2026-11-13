# How to Run — app-sdn110pasirkaliki

Panduan menjalankan aplikasi di lokal. Ditulis supaya **manusia maupun AI** bisa langsung mengikutinya. Semua langkah sudah diuji dari clone bersih di Windows 10 + XAMPP PHP 8.2 (14 Nov 2026).

## 1. Prasyarat
| Tool | Versi | Cek |
|------|-------|-----|
| PHP | ≥ 8.2 (produksi 8.3) | `php -v` |
| Composer | 2.x | `composer --version` |
| Node.js | ≥ 20 (diuji 22) | `node -v` |
| Git | apa saja | `git --version` |

Ekstensi PHP wajib: `intl`, `zip`, `gd`, `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `bcmath`, `curl`. Cek: `php -m`.

**Windows/XAMPP:** `intl`, `zip`, `gd`, `sqlite3` nonaktif secara default. Aktifkan dengan menghapus `;` di depan baris `extension=intl`, `extension=zip`, `extension=gd`, dan `extension=sqlite3` di `C:\xampp\php\php.ini` (backup dulu file-nya). Tanpa `intl`, Filament gagal di-install.

## 2. Setup pertama kali
```bash
git clone https://github.com/mughny18/app-sdn110pasirkaliki.git
cd app-sdn110pasirkaliki
composer run setup
```
`composer run setup` menjalankan: `composer install` → salin `.env.example` ke `.env` → `key:generate` → `migrate` (otomatis membuat `database/database.sqlite`) → `npm install` → `npm run build`.

Lalu tautkan folder unggahan agar gambar tampil di website:
```bash
php artisan storage:link
```

Isi role bawaan, profil sekolah (data Dapodik), **akun demo**, dan **konten contoh** (berita/agenda/pengumuman/SPMB bertanda "(Contoh)"). Akun & konten demo hanya dibuat di `APP_ENV=local`/`testing`:
```bash
php artisan db:seed
```
| Email | Role | Panel |
|-------|------|-------|
| `super.admin@sdn110.test` | Super Admin | `/admin` |
| `kepala.sekolah@sdn110.test` | Kepala Sekolah | `/admin` |
| `admin.konten@sdn110.test` | Admin Konten | `/admin` |
| `wali.kelas@sdn110.test` | Guru Wali Kelas | `/admin` |
| `guru.mapel@sdn110.test` | Guru Mapel | `/admin` |
| `ortu@sdn110.test` | Orang Tua | `/ortu` |

Password semua akun demo: `password`.

Data akademik contoh (fiktif): tahun ajaran 2026/2027, kelas 1A–6A masing-masing 8 siswa. `wali.kelas@sdn110.test` adalah wali kelas **4A**, `guru.mapel@sdn110.test` mengajar **PJOK** di 4A–6A, dan `ortu@sdn110.test` adalah orang tua salah satu siswa 4A.

**Di HP**: buka `http://<IP-komputer>:8000/admin` (jalankan `php artisan serve --host=0.0.0.0`), lalu menu browser → "Tambahkan ke layar utama" agar tampil seperti aplikasi.

**Login meminta kode OTP email.** Di lokal email tidak terkirim, jadi kodenya dibaca dari `storage/logs/laravel.log` (cari "Gunakan kode berikut" di email terakhir). Aturannya sama dengan produksi: kode berlaku 5 menit, kode hangus setelah 5 kali salah, kirim ulang hanya setiap 60 detik (maks 5 kode per jam), dan 10 kegagalan berturut-turut mengunci akun selama 15 menit.

**Ingat perangkat.** Di layar kode, centang "Ingat perangkat ini" supaya login berikutnya di browser yang sama tidak meminta kode (guru 7 hari, ortu 30 hari, Super Admin tidak bisa). Daftar dan pencabutannya ada di menu akun (ikon profil, kanan atas) → **Perangkat & sesi**.

**Konfirmasi identitas.** Untuk perubahan penting (sekarang: membuat, mengubah, atau menghapus Role), Anda diminta memasukkan password dan kode lagi. Setelah itu bebas selama 10 menit.

**Super Admin wajib aplikasi authenticator.** Saat pertama masuk dengan `super.admin@sdn110.test` (pakai OTP email), Anda diarahkan ke halaman **Profil** dan belum bisa membuka halaman lain sebelum memasang Google Authenticator/Authy dan menyimpan kode pemulihannya. Setelah itu Super Admin masuk dengan kode dari aplikasi, bukan email.

User tanpa role tidak bisa masuk panel mana pun. `php artisan make:filament-user` membuat user **tanpa role**, jadi setelahnya beri role, misalnya: `php artisan shield:super-admin --user=<id>`.

## 3. Menjalankan
**macOS/Linux:**
```bash
composer run dev     # server + queue + log (pail) + vite sekaligus
```

**Windows:** `composer run dev` **tidak jalan**, karena `php artisan pail` butuh ekstensi `pcntl` yang tidak ada di Windows, dan `--kill-others` ikut mematikan proses lain. Jalankan terpisah di beberapa terminal:
```bash
php artisan serve                              # terminal 1 (wajib)
npm run dev                                    # terminal 2 (bila mengubah CSS/JS publik; tanpa ini pakai hasil npm run build)
php artisan queue:listen --tries=1 --timeout=0 # terminal 3 (bila menguji email/job)
```
Log: lihat `storage/logs/laravel.log`.

## 4. URL lokal
| URL | Isi |
|-----|-----|
| http://127.0.0.1:8000/ | Website publik: Beranda, `/profil`, `/guru-dan-staf`, `/berita`, `/agenda`, `/pengumuman`, `/spmb`, `/kontak`, `/sitemap.xml` |
| http://127.0.0.1:8000/admin | Panel admin & guru (akun demo staf, lihat §2). Konten website ada di grup menu **Website** (login sebagai `admin.konten@sdn110.test`). Menu **Role** dan **Riwayat aktivitas** untuk Super Admin |
| http://127.0.0.1:8000/ortu | Portal orang tua |

Email (OTP, undangan) di lokal tidak dikirim: `MAIL_MAILER=log` menulisnya ke `storage/logs/laravel.log`. Bila ingin melihat email seperti di inbox, pakai Mailpit dan set `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`.

## 5. Test & kualitas
```bash
php artisan test                    # semua test
php artisan test --filter=NamaTest  # satu test/kelas
./vendor/bin/pint                   # format kode (Windows: vendor\bin\pint)
```

## 6. Setelah `git pull`
```bash
composer install
npm install && npm run build
php artisan migrate
php artisan db:seed --class=RoleSeeder   # aman diulang; menambah role baru bila ada
php artisan optimize:clear
```

## 7. Masalah umum
| Gejala | Penyebab & solusi |
|--------|-------------------|
| `ext-intl is missing` saat `composer install` | Aktifkan `extension=intl` di `php.ini` (lihat §1) |
| `The [pcntl] extension is required` / `composer run dev` langsung berhenti | Windows; jalankan proses terpisah (§3) |
| `/admin` tampil tanpa style | `npm run build` belum dijalankan, atau jalankan `php artisan filament:assets` |
| `Vite manifest not found` | `npm run build` (atau `npm run dev` sedang jalan) |
| `database.sqlite does not exist` | `php artisan migrate` lalu jawab *yes*, atau buat file kosong `database/database.sqlite` |
| Perubahan `.env` tidak terbaca | `php artisan config:clear` |
| "Terlalu banyak percobaan masuk" saat mencoba-coba di lokal | Akun/IP terkunci 15 menit. Buka di lokal: `php artisan tinker --execute="App\Models\User::query()->update(['locked_until' => null]);"` lalu `php artisan cache:clear` |
| Akun demo Super Admin kehilangan akses authenticator | Lokal saja: `php artisan tinker --execute="App\Models\User::where('email','super.admin@sdn110.test')->update(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null]);"` |

## 8. Konfigurasi lokal penting (`.env`)
Default `.env.example` sudah cocok untuk lokal: `DB_CONNECTION=sqlite`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database` (wajib bukan `array`, karena MFA Filament menyimpan state di cache), `MAIL_MAILER=log`.

**Jangan** commit `.env`, dan jangan memakai data siswa asli di lokal (pakai data sintetis). Lihat bagian "Aturan data" di `README.md`.

## 9. Jadwal otomatis, backup & pemulihan
Semua tugas otomatis ada di `routes/console.php` (antrean email, backup harian, pemangkasan audit log). Di lokal jalankan `php artisan schedule:work`, atau perintahnya satu per satu:
```bash
php artisan backup:run       # buat backup sekarang
php artisan backup:list      # daftar backup + status sehat
php artisan backup:clean     # hapus backup > 30 hari
```
Backup = **zip terenkripsi** (AES-256, password `BACKUP_ARCHIVE_PASSWORD` di `.env`) berisi database dan `storage/app` (file unggahan). Lokasi lokal: `storage/app/private/backups/sdn110-backup/`. `.env` sengaja **tidak** ikut.

**Pemulihan (uji minimal tiap 3 bulan, docs 06 §4):**
1. Siapkan `APP_KEY` yang lama (dicadangkan terpisah, bukan dari zip). Tanpa itu, data terenkripsi seperti NIK dan secret TOTP tidak bisa dibaca.
2. Ekstrak zip dengan password backup (7-Zip: klik kanan → Extract, masukkan password).
3. Database:
   - Lokal (SQLite): salin `database/database.sqlite` dari zip ke folder `database/`.
   - Produksi (MySQL): impor file `db-dumps/mysql-*.sql` lewat phpMyAdmin atau `mysql -u USER -p NAMA_DB < file.sql`.
4. File unggahan: salin isi `storage/app` dari zip ke `storage/app`.
5. Pastikan `.env` memakai `APP_KEY` yang lama, lalu `php artisan optimize:clear` dan cek login.

## 10. Deploy produksi
Belum dibuat (Fase 1). Rencananya: shared hosting cPanel, document root ke `public/`, cron `* * * * * php artisan schedule:run`. Lihat `02-STACK.md` dan `05-SPEC-BE.md` di repo docs.
