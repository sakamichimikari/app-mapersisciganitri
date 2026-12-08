<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Event;
use App\Models\Extracurricular;
use App\Models\Page;
use App\Models\Post;
use App\Models\SchoolProfile;
use App\Models\SpmbInfo;
use App\Models\Staff;
use Illuminate\Database\Seeder;

/**
 * Konten CONTOH untuk development lokal (bukan data asli). Judul berita/agenda ditandai
 * "(Contoh)". Nama guru fiktif. Hanya dijalankan di local/testing (lihat DatabaseSeeder).
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        // SEC-39: seeder ini menimpa halaman (mis. kebijakan privasi) dan bisa dipanggil langsung di produksi.
        abort_unless(app()->environment(['local', 'testing']), 403, 'Seeder demo hanya untuk local/testing.');

        $profile = SchoolProfile::query()->first();
        $profile?->update([
            'vision' => 'Mencetak generasi tafaqquh fiddin yang berakhlak mulia dan siap berdakwah kepada umat.',
            'mission' => '<ol><li>(Contoh) Menyelenggarakan pendidikan diniyah dan umum yang berlandaskan Al-Qur\'an dan As-Sunnah.</li><li>Membina santri yang beradab, berpikir kritis, dan berdakwah.</li><li>Membiasakan ibadah, tahfizh, dan bahasa Arab dalam kehidupan pesantren.</li><li>Menjalin kerja sama yang baik dengan orang tua, jam\'iyyah, dan masyarakat.</li></ol>',
            'history' => '<p>(Contoh) MA Persis Ciganitri merupakan bagian dari Pesantren Persatuan Islam 84 Ciganitri, Kabupaten Bandung. Sejarah lengkap akan diperbarui oleh madrasah.</p>',
            'headmaster_greeting' => "(Contoh) Assalamu'alaikum warahmatullahi wabarakatuh, Bapak dan Ibu yang kami hormati.\n\nTerima kasih atas kepercayaan Bapak/Ibu kepada MA Persis Ciganitri. Website ini kami hadirkan agar Bapak/Ibu mudah mengikuti kegiatan madrasah, membaca pengumuman, dan menghubungi kami.\n\nMari bersama-sama mendampingi santri tumbuh menjadi generasi yang beradab, berpikir kritis, dan siap berdakwah.",
            'school_hours' => 'Sabtu–Kamis, 07.00–14.00',
        ]);

        $categories = collect(['Kegiatan', 'Prestasi', 'Akademik', 'Pengumuman', 'SPMB'])
            ->mapWithKeys(fn (string $name, int $i) => [$name => Category::firstOrCreate(['name' => $name], ['sort' => $i])]);

        $posts = [
            ['Prestasi', '(Contoh) Santri Kelas XI Juara 2 Lomba Khithabah Bahasa Arab Tingkat Kabupaten', 3],
            ['Kegiatan', '(Contoh) Santri dan Asatidz Melaksanakan Kerja Bakti Lingkungan Pesantren', 6],
            ['Akademik', '(Contoh) Persiapan Penilaian Akhir Semester Ganjil', 10],
            ['Kegiatan', '(Contoh) Program Tahfizh Kelas X Memasuki Juz Ketiga', 15],
        ];

        foreach ($posts as [$category, $title, $daysAgo]) {
            Post::firstOrCreate(['title' => $title], [
                'category_id' => $categories[$category]->id,
                'body' => '<p>Ini adalah berita contoh untuk melihat tampilan website. Isi berita asli ditulis oleh admin madrasah lewat panel admin.</p><p>Berita yang baik menjawab apa, siapa, kapan, dan di mana, ditambah satu atau dua foto kegiatan (dengan izin orang tua bila ada wajah santri).</p>',
                'is_published' => true,
                'published_at' => now()->subDays($daysAgo)->setTime(9, 0),
            ]);
        }

        $events = [
            ['(Contoh) Rapat Orang Tua Santri Kelas XII', 5, '09:00', '11:00', 'Aula pesantren'],
            ['(Contoh) Penilaian Akhir Semester', 18, '07:30', '10:00', 'Ruang kelas masing-masing'],
            ['(Contoh) Pembagian Rapor Semester Ganjil', 33, '08:00', '12:00', 'Ruang kelas masing-masing'],
        ];

        foreach ($events as [$title, $inDays, $start, $end, $location]) {
            $date = now()->addDays($inDays)->toDateString();
            Event::firstOrCreate(['title' => $title], [
                'starts_at' => "{$date} {$start}",
                'ends_at' => "{$date} {$end}",
                'location' => $location,
                'description' => '<p>Keterangan agenda contoh. Agenda asli diisi admin madrasah.</p>',
            ]);
        }

        Announcement::firstOrCreate(['title' => '(Contoh) Pengumpulan formulir data orang tua'], [
            'body' => "Mohon formulir data orang tua dikembalikan ke wali kelas paling lambat hari Jumat.\nTerima kasih atas kerja samanya.",
            'published_at' => now()->subDays(3),
        ]);

        $staff = [
            ['(Contoh) Kepala Madrasah', 'Kepala Madrasah', null, 'pimpinan'],
            ['(Contoh) Ustadz Wali Kelas X', 'Wali Kelas X', null, 'guru'],
            ['(Contoh) Ustadzah Wali Kelas XI', 'Wali Kelas XI', null, 'guru'],
            ['(Contoh) Ustadz Bahasa Arab', 'Guru', 'Bahasa Arab', 'guru'],
            ['(Contoh) Ustadz Tahfizh', 'Guru', 'Tahfizh Al-Qur\'an', 'guru'],
            ['(Contoh) Staf Tata Usaha', 'Staf Tata Usaha', null, 'tendik'],
        ];

        foreach ($staff as $i => [$name, $position, $subject, $group]) {
            Staff::firstOrCreate(['name' => $name], [
                'position' => $position,
                'subject' => $subject,
                'group' => $group,
                'sort' => $i,
            ]);
        }

        Page::firstOrCreate(['slug' => 'sarana-prasarana'], [
            'title' => 'Sarana dan prasarana',
            'summary' => '(Contoh) Fasilitas yang tersedia untuk kegiatan belajar.',
            'body' => '<ul><li>(Contoh) Ruang kelas</li><li>Masjid</li><li>Asrama santri putra dan putri</li><li>Perpustakaan</li><li>Lapangan olahraga</li></ul><p>Isi halaman ini akan diperbarui admin madrasah.</p>',
            'show_in_menu' => true,
            'sort' => 1,
        ]);
        Page::firstOrCreate(['slug' => 'kebijakan-privasi'], [
            'title' => 'Kebijakan privasi',
            'summary' => 'Bagaimana madrasah menjaga data pribadi santri, orang tua, dan pengunjung website.',
            'body' => '<p><strong>Draf, menunggu persetujuan kepala madrasah (docs 06 §4).</strong></p><h2>Data yang kami kumpulkan</h2><p>Melalui form kontak: nama, kontak, dan isi pesan. Melalui portal orang tua: data santri dan wali sesuai EMIS/Dapodik.</p><h2>Untuk apa</h2><p>Hanya untuk keperluan layanan pendidikan dan komunikasi madrasah. Data tidak dijual atau dibagikan untuk iklan.</p><h2>Penyimpanan</h2><p>Data disimpan di server di Indonesia. Cadangan terenkripsi disimpan di layanan Google Drive milik madrasah. Pesan form kontak dihapus setelah 1 tahun.</p><h2>Hak Anda</h2><p>Orang tua dapat melihat dan mengajukan perbaikan data anaknya lewat portal orang tua atau langsung ke madrasah.</p><h2>Penanggung jawab</h2><p>Kepala madrasah, dibantu operator madrasah.</p>',
            'show_in_menu' => false,
        ]);

        SpmbInfo::firstOrCreate(['academic_year' => '2027/2028'], [
            'is_active' => true,
            'intro' => 'Pendaftaran santri baru MA Persis Ciganitri dilakukan lewat web SPMB madrasah.',
            'quota' => 60,
            'official_url' => config('services.psb.url'),
        ]);

        // Fase 5c: prestasi & ekstrakurikuler contoh (galeri/unduhan butuh file, diisi manual lewat panel).
        foreach ([
            ['(Contoh) Juara 2 Lomba Khithabah Bahasa Arab', 'kota', 'Santri Kelas XI', 40],
            ['(Contoh) Juara 1 Musabaqah Tilawatil Qur\'an', 'kota', 'Santri Kelas X', 90],
            ['(Contoh) Juara 3 Olimpiade Sains Madrasah', 'provinsi', 'Santri Kelas XII', 200],
        ] as [$title, $level, $achiever, $daysAgo]) {
            Achievement::firstOrCreate(['title' => $title], ['level' => $level, 'achiever' => $achiever, 'achieved_on' => now()->subDays($daysAgo)->toDateString()]);
        }

        foreach ([
            ['Pramuka', 'Kamis, 14.00–15.30', '(Contoh) Pembina Pramuka'],
            ['Muhadharah (Latihan Dakwah)', 'Rabu, 19.30–21.00', '(Contoh) Ustadz Pembina'],
            ['Tahfizh Al-Qur\'an', 'Setiap ba\'da Subuh', '(Contoh) Ustadz Tahfizh'],
        ] as $i => [$name, $schedule, $coach]) {
            Extracurricular::firstOrCreate(['name' => $name], ['schedule' => $schedule, 'coach' => $coach, 'sort' => $i, 'description' => '<p>(Contoh) Keterangan kegiatan akan diperbarui oleh madrasah.</p>']);
        }
    }
}
