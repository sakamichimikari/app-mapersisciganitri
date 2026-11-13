# Changelog

Semua perubahan penting pada aplikasi dicatat di sini.
Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/), versi mengikuti [Semantic Versioning](https://semver.org/lang/id/).

Progres proyek secara keseluruhan (fase, blocker, langkah berikutnya, cara lanjut di device lain) ada di `11-PROGRESS.md` repo [docs-sdn110pasirkaliki](https://github.com/mughny18/docs-sdn110pasirkaliki).

**Cara mengisi:** tambahkan poin di `[Unreleased]` pada setiap PR/commit yang mengubah perilaku, dikelompokkan sebagai Ditambahkan / Diubah / Diperbaiki / Dihapus / Keamanan. Saat rilis/deploy, ganti `[Unreleased]` menjadi nomor versi + tanggal, lalu buat `[Unreleased]` baru yang kosong.

## [Unreleased]

### Ditambahkan
- Kerangka **Laravel 12.72** + **Filament v4.16** (14 Nov 2026).
- Panel Filament `admin` (`/admin`) dan `ortu` (`/ortu`), keduanya dengan halaman login.
- `README.md`: setup lokal, perintah umum, aturan data.
- `CHANGELOG.md` (file ini).
- `HOW-TO-RUN.md`: cara menjalankan lokal, diuji dari clone bersih (Windows + XAMPP). Mencatat bahwa `composer run dev` tidak jalan di Windows karena Pail butuh `pcntl`.
- `CLAUDE.md`: panduan untuk AI (rujukan ke HOW-TO-RUN, repo docs, arsitektur, batasan shared hosting & data pribadi).

- **MFA (Fase 1 langkah 3)**: panel `admin` memakai TOTP + kode pemulihan + OTP email; panel `ortu` memakai OTP email. Masa berlaku OTP 5 menit. Halaman profil aktif di kedua panel.
- Migrasi kolom MFA di `users` (`has_email_authentication` default true, `app_authentication_secret`, `app_authentication_recovery_codes`).
- `tests/Feature/Auth/MultiFactorAuthenticationTest.php`: mengunci perilaku MFA bawaan yang diandalkan (hash OTP, sekali pakai, kedaluwarsa, throttle, enkripsi TOTP).

- **RBAC (Fase 1 langkah 4–5)**: spatie/laravel-permission 6.25 + Filament Shield 4.3 (menu Role di `/admin/shield/roles`). Role bawaan di `app/Support/Roles.php`: `super_admin`, `kepala_sekolah`, `admin_konten`, `wali_kelas`, `guru_mapel`, `ortu`. `RoleSeeder` idempoten.
- `User::canAccessPanel()`: staf → `/admin`, ortu → `/ortu`, tanpa role → ditolak.
- Akun demo per role di `DatabaseSeeder` (hanya `local`/`testing`).
- `tests/Feature/Auth/PanelAccessTest.php`: matriks role × panel, akses HTTP, Super Admin via Gate, menu Role hanya untuk Super Admin.

- `App\Notifications\Auth\EmailOtpCode`: email OTP berbahasa Indonesia tanpa tautan login, **dikirim langsung** (bukan queue).

- **Lapisan auth kustom, bagian 6a–6b** (docs 05 §1a):
  - `SchoolEmailAuthentication`: kode OTP hangus setelah 5 kali salah, jeda kirim ulang 60 detik, maks 5 kode per jam, dan tombol aktif/nonaktif OTP email di profil dihilangkan.
  - Halaman login kustom (`App\Filament\Auth\Login`) + `LoginLockout`: 10 kegagalan berturut-turut (password/OTP/TOTP) mengunci akun 15 menit dan mengirim email `AccountLocked`; 10 kegagalan dari satu IP memblokir IP 15 menit. Kolom baru `users.locked_until`.
  - `EnsureSuperAdminHasAppAuthentication`: Super Admin tanpa TOTP diarahkan ke Profil sampai memasangnya; setelah TOTP aktif, Super Admin tidak bisa lagi memakai OTP email.
  - `tests/Feature/Auth/LoginSecurityTest.php` + test tambahan, total 35 test.

- **Ingat perangkat (6c)**: centang "Ingat perangkat ini selama N hari" di layar kode verifikasi (guru/staf 7 hari, ortu 30 hari, tidak tersedia untuk Super Admin). Di perangkat yang diingat, login cukup dengan password. Tabel `trusted_devices` (hanya hash token). Ganti password mencabut semua perangkat.
- Halaman **Perangkat & sesi** (menu akun, kedua panel): daftar sesi aktif dan perangkat yang diingat, dengan tombol Keluarkan/Lupakan dan "Keluar dari semua perangkat lain".
- Tema panel bersama `resources/css/filament/sekolah/theme.css` (dasar untuk warna/font sekolah nanti).
- `tests/Feature/Auth/TrustedDevicesTest.php`, total 44 test.

- **Sudo mode (6d)**: halaman **Konfirmasi identitas** (password + kode dari aplikasi authenticator, atau kode email), berlaku 10 menit, maks 5 percobaan per 10 menit, kembali ke halaman asal (hanya di panel yang sama). Berlaku juga untuk Super Admin. Dipasang pada membuat/mengubah role (halaman) dan menghapus role (tombol). Trait `RequiresSudoMode` + `SudoMode::guard()` siap dipakai di fitur berikutnya.
- Resource Role dari Shield dipublikasikan ke `app/Filament/Resources/Roles`.
- `tests/Feature/Auth/SudoModeTest.php`, total 52 test.

- **Audit log (7a)**: tabel `audit_logs` yang tidak bisa diubah/dihapus dari aplikasi, dipangkas setelah 2 tahun. Trait `Auditable` (field sensitif hanya dicatat namanya). Mencatat login/logout/gagal/terkunci, role & izin, perangkat diingat/dilupakan, konfirmasi identitas. Menu **Riwayat aktivitas** (hanya baca) untuk Super Admin & Kepala Sekolah.
- Email **"Ada yang masuk dari perangkat baru"** (tidak dikirim saat login pertama).
- **Backup (7b)**: spatie/laravel-backup 9, zip terenkripsi AES-256 (database + `storage/app`, tanpa `.env`), harian 01:30, retensi 30 hari, email hanya bila gagal. Disk lokal `backups`. Panduan pemulihan di `HOW-TO-RUN.md` §9.
- Scheduler `routes/console.php`: queue worker tiap menit (cocok untuk cron shared hosting), backup, pemangkasan audit log, pembersihan token reset.
- Izin bawaan per role di `Roles::defaultPermissions()` (diterapkan `RoleSeeder`).

- **Website publik (Fase 2)**, gaya formal/institusional: Beranda (info kontak/foto beranda, data siswa/guru/rombel, pengumuman, agenda, berita terbaru, sambutan kepala sekolah), Profil, Guru & Staf, Berita (kategori + pencarian), Agenda, Pengumuman, SPMB (info + tautan portal resmi), Kontak, halaman statis, `sitemap.xml`, `robots.txt` (blok `/admin`, `/ortu`). Pita pengumuman penting, carousel aksesibel (bisa dijeda, hormati "kurangi gerakan"), meta SEO/Open Graph, font Lexend dibundel lokal.
- **Form kontak** (Livewire `ContactForm`): honeypot, jebakan waktu 3 detik, batas 3 pesan/10 menit per IP, Cloudflare Turnstile opsional (`TURNSTILE_*`).
- **CMS (Fase 2)** di panel admin, grup menu **Website**: Profil sekolah, Berita + Kategori, Agenda, Pengumuman, Gambar beranda, Info SPMB, Guru & Staf, Halaman lain, dan grup **Kotak masuk**: Pesan dari website (badge jumlah pesan baru, otomatis "dibaca" saat dibuka).
- Aturan upload gambar seragam (`Fields::image`): JPG/PNG/WebP saja, maks 4 MB, diperkecil di browser (EXIF terbuang). HTML editor dibersihkan HTMLPurifier saat disimpan (`SanitizesHtml`). Slug otomatis (`HasSlug`).
- Izin bawaan: Admin Konten mengelola semua konten; Kepala Sekolah melihat semua konten & mengubah profil sekolah.
- Seeder: `SchoolProfileSeeder` (data Dapodik, aman di produksi), `DemoContentSeeder` (konten contoh, lokal saja).
- Panel memakai warna merah sekolah dan font Lexend lokal; widget info Filament dihapus.
- Test: `PublicSiteTest`, `CmsTest`, total 96 test.

- **Akademik (Fase 3)**:
  - 3a Data induk: tahun ajaran (+semester), mapel, kelas/rombel, penugasan mengajar, siswa & wali (NIK/KK terenkripsi + blind index `BLIND_INDEX_KEY`, URL ULID). Pembatasan data: wali kelas → kelasnya, guru mapel → kelas yang diajar, ortu → anaknya, selain itu 404. Lihat NIK utuh: izin khusus + konfirmasi identitas + audit.
  - 3b Impor siswa dari Excel Dapodik/templat dengan pratinjau (maks 5 MB/2000 baris, file privat dihapus).
  - 3c Absensi harian untuk HP (default Hadir, koreksi guru maks H+3) + rekap bulanan.
  - 3d Input nilai per penilaian + rilis ke orang tua.
  - 3e Undangan portal ortu (kode dicetak + tautan email, maks 200 email/hari), aktivasi (kode → OTP → password), portal ortu (anak saya, kehadiran, nilai yang dirilis).
  - 3f Pengajuan perubahan data ortu → verifikasi wali kelas → persetujuan operator; ekspor untuk Dapodik.
- **Tampilan HP rasa aplikasi**: tab bar bawah per role, mode SPA, PWA bisa dipasang (tanpa cache), beranda staf berisi ubin aksi cepat.
- Test akademik, impor, absensi, nilai, portal ortu, pengajuan: total 143 test.

### Diperbaiki (Fase 3)
- `SudoMode::guard` kini memeriksa juga saat modal dibuka (isi modal sensitif sebelumnya bisa tampil tanpa konfirmasi).
- Parameter closure Filament harus bernama `$query` (filter Agenda & tabel Siswa sebelumnya error 500).
- Kolom tanggal absensi disimpan `Y-m-d` (cast `date` membuat data tak terbaca di SQLite).

### Diubah
- Locale aplikasi `id` (Faker `id_ID`) dan `APP_NAME="SDN 110 Pasirkaliki Komarabudi"` di `.env.example`.

### Diperbaiki
- OTP email bawaan Filament dikirim lewat queue (`ShouldQueue`), sehingga di shared hosting bisa telat sampai 1 menit dan di lokal tidak muncul sampai worker jalan. Kedua panel sekarang memakai `EmailOtpCode` (sinkron).

### Keamanan
- Super Admin mendapat semua izin lewat `Gate::before` (`define_via_gate`). Role `panel_user` bawaan Shield dimatikan, supaya akses panel hanya dari role eksplisit.
- Secret TOTP dan kode pemulihan disimpan terenkripsi (cast dari Filament) dan disembunyikan dari serialisasi.
- `.gitignore` memblokir file yang berpotensi berisi data pribadi: `*.sql`, `*.sql.gz`, `*.zip`, `*.xlsx`, `*.xls`, `*.csv`, `/backups`, `.env.*` (kecuali `.env.example`).

### Belum dikerjakan (Fase 1)
- Permission per resource (dibuat dengan `shield:generate` saat resource pertama ada) dan pembagian izin per role.
- Deploy ke hosting dan disk backup Google Drive (ditunda: fokus lokal).
