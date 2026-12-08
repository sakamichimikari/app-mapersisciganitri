<?php

use App\Http\Controllers\Admin\WebsitePreviewController;
use App\Http\Controllers\Public\SiteController;
use App\Http\Middleware\WebsiteMaintenanceMode;
use App\Http\Controllers\Public\SitemapController;
use Illuminate\Support\Facades\Route;

/*
| Website publik (docs 03 §1). Halaman dirender server (Blade) untuk SEO dan kecepatan.
| Panel admin (/admin) dan portal ortu (/ortu) didaftarkan oleh Filament.
*/

Route::controller(SiteController::class)->middleware(WebsiteMaintenanceMode::class)->group(function (): void {
    Route::get('/', 'home')->name('home');
    Route::get('/profil', 'profile')->name('profil');
    Route::get('/guru-dan-staf', 'staff')->name('guru.index');
    Route::get('/berita', 'posts')->name('berita.index');
    Route::get('/berita/kategori/{category:slug}', 'posts')->name('berita.kategori');
    Route::get('/berita/{post:slug}', 'post')->name('berita.show');
    Route::get('/agenda', 'events')->name('agenda.index');
    Route::get('/agenda/{event:slug}', 'event')->name('agenda.show');
    Route::get('/pengumuman', 'announcements')->name('pengumuman.index');
    Route::get('/galeri', 'albums')->name('galeri.index');
    Route::get('/galeri/{album:slug}', 'album')->name('galeri.show');
    Route::get('/prestasi', 'achievements')->name('prestasi.index');
    Route::get('/ekstrakurikuler', 'extracurriculars')->name('ekskul.index');
    Route::get('/unduhan', 'documents')->name('unduhan.index');
    Route::get('/unduhan/{document:slug}', 'download')->name('unduhan.download');
    Route::get('/spmb', 'spmb')->name('spmb');
    Route::get('/kontak', 'contact')->name('kontak');
    Route::get('/halaman/{page:slug}', 'page')->name('halaman.show');
});

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// Pratinjau website oleh staf saat mode perawatan menyala (App\Support\WebsiteMaintenance).
Route::get('/pratinjau-web', [WebsitePreviewController::class, 'start'])->name('pratinjau.mulai');
Route::get('/pratinjau-web/keluar', [WebsitePreviewController::class, 'stop'])->name('pratinjau.keluar');
