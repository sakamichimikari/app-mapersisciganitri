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

### Keamanan
- Secret TOTP dan kode pemulihan disimpan terenkripsi (cast dari Filament) dan disembunyikan dari serialisasi.
- `.gitignore` memblokir file yang berpotensi berisi data pribadi: `*.sql`, `*.sql.gz`, `*.zip`, `*.xlsx`, `*.xls`, `*.csv`, `/backups`, `.env.*` (kecuali `.env.example`).

### Belum dikerjakan (Fase 1)
- `canAccessPanel()` belum diimplementasikan. Di produksi Filament menolak semua user sampai ini dibuat.
- RBAC (Shield), lapisan auth kustom (batas percobaan per kode, lockout, jeda kirim ulang, MFA wajib Super Admin, blokir nonaktifkan OTP email, ingat perangkat, sudo mode), audit log, backup.
