---
name: security-gate
description: WAJIB dijalankan setiap kali fitur baru atau perubahan kode selesai dikerjakan, SEBELUM menyatakan "selesai", commit untuk MR, atau push. Menjalankan security gate proyek ini (tes, pemeriksaan invarian, checklist per jenis fitur, review kode 4 bidang untuk perubahan berisiko, laporan, perbaikan). Pakai juga sebelum rilis/go-live, setelah update Laravel/Filament/Livewire, atau bila diminta audit keamanan. Mencakup auth/OTP/sesi, role/policy, data siswa/wali/pengajuan, upload/unduh/ekspor, konfigurasi, dependensi.
---

# Security Gate (website sekolah)

Aplikasi ini menyimpan **data pribadi anak** (NIK/KK, nilai, absensi). Fitur tidak boleh dianggap selesai sebelum gate ini dijalankan dan hasilnya dicatat.

Semua panduan ada di repo docs, folder `../docs/security-gate/` (biasanya berdampingan dengan repo ini; jika tidak ada, minta user menunjukkan lokasinya, jangan mengarang isinya):

1. **Baca `../docs/security-gate/FITUR-BARU.md`**: pilih mode **RINGAN** (setiap fitur) atau **PENUH** (menyentuh auth/otorisasi/data anak/upload/ekspor/konfigurasi/dependensi, rilis, go-live; ragu = PENUH).
2. Mode **RINGAN**: jalankan `php artisan test`, `vendor/bin/pint --dirty`, audit dependensi bila lockfile berubah, pemeriksaan invarian (RUNBOOK Langkah 2), lalu centang checklist jenis fitur di FITUR-BARU Bagian 3 dan beri test untuk setiap butir yang berlaku.
3. Mode **PENUH**: ikuti **seluruh `../docs/security-gate/RUNBOOK.md`** (otomatis → invarian → triage → review 4 bidang, paralel bila ada subagen → verifikasi ulang → laporan `../docs/security-reports/REPORT-<tanggal>.md` dari `TEMPLATE-LAPORAN.md` → perbaikan + uji ulang → verdict).
4. Catat hasil: baris `Security gate: RINGAN|PENUH, <n> test lulus, <catatan>` di pesan commit, entri di `14-CHANGELOG.md` dan `11-PROGRESS.md` (repo docs).

## Aturan yang tidak boleh dilanggar
- Jangan mengarang hasil: alat yang tidak terpasang atau test yang tidak dijalankan = **"belum dicek"**. Jangan menulis "aman"; tulis "tidak ditemukan temuan pada cakupan ini".
- Jangan membaca atau mencetak isi `.env`, dump SQL, backup, atau data siswa asli. Uji hanya di lokal (localhost, akun demo seeder).
- Jangan commit/push kecuali user memintanya; commit dengan path eksplisit, pesan singkat, tanpa Co-Authored-By.
- Perbaikan yang mengubah perilaku atau desain: tanya user dulu. Perbaikan kecil yang jelas: langsung, dengan test yang gagal bila perbaikannya dilepas.
- Jika ada session lain yang mengedit `app/`, bekerja di git worktree terpisah.
- Fitur belum selesai bila ada temuan CRITICAL/HIGH terbuka, suite gagal, atau invarian gagal.
