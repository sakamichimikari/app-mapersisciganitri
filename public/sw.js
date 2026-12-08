/*
 * Service worker MA Persis Ciganitri: hanya agar aplikasi bisa dipasang di layar utama HP.
 * SENGAJA tidak menyimpan cache apa pun (docs 08 C8): data siswa tidak boleh tertinggal
 * di perangkat bersama. Semua permintaan langsung ke jaringan.
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));
