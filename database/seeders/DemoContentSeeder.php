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
            'vision' => '(Contoh) Terwujudnya peserta didik yang beriman, berakhlak mulia, cerdas, dan peduli lingkungan.',
            'mission' => '<ol><li>Menanamkan kebiasaan ibadah dan sikap jujur sejak dini.</li><li>Menyelenggarakan pembelajaran yang aktif dan menyenangkan.</li><li>Membiasakan hidup bersih dan menjaga lingkungan sekolah.</li><li>Menjalin kerja sama yang baik dengan orang tua dan masyarakat.</li></ol>',
            'history' => '<p>(Contoh) Sekolah berdiri pada tahun 1962 di kawasan Pasirkaliki, Kota Bandung. Sejak itu sekolah terus berkembang bersama warga sekitar.</p>',
            'headmaster_greeting' => "(Contoh) Assalamu'alaikum warahmatullahi wabarakatuh, Bapak dan Ibu yang kami hormati.\n\nTerima kasih sudah mempercayakan pendidikan putra-putri Bapak/Ibu kepada kami. Website ini kami buat supaya Bapak/Ibu mudah mengikuti kegiatan sekolah, membaca pengumuman, dan menghubungi kami kapan saja.\n\nMari bersama-sama mendampingi anak-anak tumbuh menjadi pribadi yang jujur, rajin, dan senang belajar.",
            'school_hours' => 'Senin–Jumat, 07.00–14.00',
        ]);

        $categories = collect(['Kegiatan', 'Prestasi', 'Akademik', 'Pengumuman', 'SPMB'])
            ->mapWithKeys(fn (string $name, int $i) => [$name => Category::firstOrCreate(['name' => $name], ['sort' => $i])]);

        $posts = [
            ['Prestasi', '(Contoh) Siswa Kelas 5 Juara 2 Lomba Pidato Bahasa Sunda Tingkat Kecamatan', 3],
            ['Kegiatan', '(Contoh) Jumat Bersih: Siswa dan Guru Merapikan Taman Sekolah', 6],
            ['Akademik', '(Contoh) Persiapan Asesmen Sumatif Akhir Semester Ganjil', 10],
            ['Kegiatan', '(Contoh) Kunjungan Belajar Kelas 4 ke Museum Geologi', 15],
        ];

        foreach ($posts as [$category, $title, $daysAgo]) {
            Post::firstOrCreate(['title' => $title], [
                'category_id' => $categories[$category]->id,
                'body' => '<p>Ini adalah berita contoh untuk melihat tampilan website. Isi berita asli ditulis oleh admin sekolah lewat panel admin.</p><p>Berita yang baik menjawab apa, siapa, kapan, dan di mana, ditambah satu atau dua foto kegiatan (dengan izin orang tua bila ada wajah siswa).</p>',
                'is_published' => true,
                'published_at' => now()->subDays($daysAgo)->setTime(9, 0),
            ]);
        }

        $events = [
            ['(Contoh) Rapat Orang Tua Kelas 6', 5, '09:00', '11:00', 'Aula sekolah'],
            ['(Contoh) Asesmen Sumatif Akhir Semester', 18, '07:30', '10:00', 'Ruang kelas masing-masing'],
            ['(Contoh) Pembagian Rapor Semester Ganjil', 33, '08:00', '12:00', 'Ruang kelas masing-masing'],
        ];

        foreach ($events as [$title, $inDays, $start, $end, $location]) {
            $date = now()->addDays($inDays)->toDateString();
            Event::firstOrCreate(['title' => $title], [
                'starts_at' => "{$date} {$start}",
                'ends_at' => "{$date} {$end}",
                'location' => $location,
                'description' => '<p>Keterangan agenda contoh. Agenda asli diisi admin sekolah.</p>',
            ]);
        }

        Announcement::firstOrCreate(['title' => '(Contoh) Sekolah libur pada Hari Guru Nasional, 25 November'], [
            'body' => 'Kegiatan belajar mengajar diliburkan. Siswa masuk kembali seperti biasa keesokan harinya.',
            'is_important' => true,
            'published_at' => now()->subDay(),
            'visible_until' => now()->addDays(14),
        ]);
        Announcement::firstOrCreate(['title' => '(Contoh) Pengumpulan formulir data orang tua'], [
            'body' => "Mohon formulir data orang tua dikembalikan ke wali kelas paling lambat hari Jumat.\nTerima kasih atas kerja samanya.",
            'published_at' => now()->subDays(3),
        ]);

        $staff = [
            ['(Contoh) Kepala Sekolah', 'Kepala Sekolah', null, 'pimpinan'],
            ['Rina Kartika, S.Pd.', 'Wali Kelas 1A', null, 'guru'],
            ['Asep Saepudin, S.Pd.', 'Wali Kelas 4B', null, 'guru'],
            ['Dewi Lestari, S.Pd.I.', 'Guru', 'Pendidikan Agama Islam', 'guru'],
            ['Budi Hartono, S.Pd.', 'Guru', 'PJOK', 'guru'],
            ['Neng Sri Wahyuni', 'Staf Tata Usaha', null, 'tendik'],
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
            'body' => '<ul><li>12 ruang kelas</li><li>Perpustakaan</li><li>Mushola</li><li>Lapangan upacara dan olahraga</li><li>UKS</li></ul><p>Isi halaman ini akan diperbarui admin sekolah.</p>',
            'show_in_menu' => true,
            'sort' => 1,
        ]);
        Page::firstOrCreate(['slug' => 'kebijakan-privasi'], [
            'title' => 'Kebijakan privasi',
            'summary' => 'Bagaimana sekolah menjaga data pribadi siswa, orang tua, dan pengunjung website.',
            'body' => '<p><strong>Draf, menunggu persetujuan kepala sekolah (docs 06 §4).</strong></p><h2>Data yang kami kumpulkan</h2><p>Melalui form kontak: nama, kontak, dan isi pesan. Melalui portal orang tua: data siswa dan wali sesuai Dapodik.</p><h2>Untuk apa</h2><p>Hanya untuk keperluan layanan pendidikan dan komunikasi sekolah. Data tidak dijual atau dibagikan untuk iklan.</p><h2>Penyimpanan</h2><p>Data disimpan di server di Indonesia. Cadangan terenkripsi disimpan di layanan Google Drive milik sekolah. Pesan form kontak dihapus setelah 1 tahun.</p><h2>Hak Anda</h2><p>Orang tua dapat melihat dan mengajukan perbaikan data anaknya lewat portal orang tua atau langsung ke sekolah.</p><h2>Penanggung jawab</h2><p>Kepala sekolah, dibantu operator sekolah.</p>',
            'show_in_menu' => false,
        ]);

        SpmbInfo::firstOrCreate(['academic_year' => '2027/2028'], [
            'is_active' => true,
            'intro' => '(Contoh) Pendaftaran siswa kelas 1 dilakukan lewat portal SPMB resmi Dinas Pendidikan Kota Bandung. Jadwal di bawah ini contoh dan akan diperbarui sesuai pengumuman resmi.',
            'quota' => 84,
            // Alamat portal resmi BELUM diverifikasi: isi dari pengumuman Disdik Kota Bandung.
            'official_url' => 'https://example.org/portal-spmb-contoh',
            'schedule' => [
                ['stage' => 'Sosialisasi', 'date_label' => 'April 2027'],
                ['stage' => 'Pendaftaran', 'date_label' => 'Juni 2027'],
                ['stage' => 'Pengumuman hasil', 'date_label' => 'Akhir Juni 2027'],
                ['stage' => 'Daftar ulang', 'date_label' => 'Awal Juli 2027'],
            ],
            'paths' => [
                ['name' => 'Domisili', 'quota' => '(contoh)', 'note' => 'Berdasarkan alamat Kartu Keluarga'],
                ['name' => 'Afirmasi', 'quota' => '(contoh)', 'note' => 'Untuk keluarga penerima bantuan'],
                ['name' => 'Mutasi', 'quota' => '(contoh)', 'note' => 'Perpindahan tugas orang tua'],
            ],
            'requirements' => '<ul><li>Usia minimal sesuai ketentuan tahun berjalan</li><li>Kartu Keluarga</li><li>Akta kelahiran</li></ul><p>Persyaratan resmi mengikuti petunjuk teknis SPMB Kota Bandung.</p>',
            'faq' => [
                ['question' => 'Apakah pendaftaran bisa dilakukan di sekolah?', 'answer' => 'Pendaftaran dilakukan lewat portal resmi. Sekolah dapat membantu bila Bapak/Ibu kesulitan mengisi.'],
                ['question' => 'Apakah ada biaya pendaftaran?', 'answer' => 'Tidak ada biaya pendaftaran di sekolah negeri.'],
            ],
            'contact_note' => 'Bila kesulitan, datang ke ruang TU pada jam layanan.',
        ]);

        // Fase 5c: prestasi & ekstrakurikuler contoh (galeri/unduhan butuh file, diisi manual lewat panel).
        foreach ([
            ['(Contoh) Juara 2 Lomba Pidato Bahasa Sunda', 'kecamatan', 'Siswa Kelas 5', 40],
            ['(Contoh) Juara 1 Lomba Baris-berbaris', 'kota', 'Tim Pramuka Siaga', 90],
            ['(Contoh) Sekolah Adiwiyata Tingkat Kota', 'kota', null, 200],
        ] as [$title, $level, $achiever, $daysAgo]) {
            Achievement::firstOrCreate(['title' => $title], ['level' => $level, 'achiever' => $achiever, 'achieved_on' => now()->subDays($daysAgo)->toDateString()]);
        }

        foreach ([
            ['Pramuka', 'Jumat, 14.00–15.30', '(Contoh) Bapak Pembina Pramuka'],
            ['Seni Tari Sunda', 'Rabu, 13.30–15.00', '(Contoh) Ibu Pelatih Tari'],
            ['Futsal', 'Sabtu, 08.00–09.30', '(Contoh) Bapak Pelatih Futsal'],
        ] as $i => [$name, $schedule, $coach]) {
            Extracurricular::firstOrCreate(['name' => $name], ['schedule' => $schedule, 'coach' => $coach, 'sort' => $i, 'description' => '<p>(Contoh) Keterangan kegiatan akan diperbarui oleh sekolah.</p>']);
        }
    }
}
