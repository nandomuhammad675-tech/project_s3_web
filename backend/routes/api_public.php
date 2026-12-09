<?php
declare(strict_types=1);

// Daftar rute publik untuk website profil sekolah (landing page).
// Aturan penting: tanpa middleware (bebas diakses tanpa login), seluruhnya read-only (hanya GET;
// metode POST/PUT/DELETE ditolak 405 oleh Router), dan hanya menampilkan kolom daftar putih (non-sensitif).

use App\Controllers\Public\EkstrakurikulerController;
use App\Controllers\Public\EventController;
use App\Controllers\Public\GaleriController;
use App\Controllers\Public\GuruController;
use App\Controllers\Public\MadingController;
use App\Controllers\Public\MediaController;
use App\Controllers\Public\PengaturanController;
use App\Controllers\Public\ProgramPembiasaanController;
use App\Core\Router;

return static function (Router $r): void {
    // Website publik (TDD §6): tanpa login, hanya GET, hanya field daftar putih.
    // Daftar profil publik guru (tanpa data sensitif seperti NIP/email/no telepon pribadi)
    $r->get('/api/public/guru',                [GuruController::class, 'index']);
    // Daftar 6 program pembiasaan sekolah (read-only)
    $r->get('/api/public/program-pembiasaan',  [ProgramPembiasaanController::class, 'index']);
    // Daftar ekstrakurikuler beserta pembina (read-only)
    $r->get('/api/public/ekstrakurikuler',     [EkstrakurikulerController::class, 'index']);
    // Daftar kegiatan/event/prestasi/kolaborasi sekolah (read-only)
    $r->get('/api/public/event',               [EventController::class, 'index']);
    // Daftar foto galeri dokumentasi sekolah (read-only)
    $r->get('/api/public/galeri',              [GaleriController::class, 'index']);
    // Daftar pengumuman/artikel mading sekolah (read-only)
    $r->get('/api/public/mading',              [MadingController::class, 'index']);
    // Pengaturan publik website: link Google Form PPDB & video profil (read-only)
    $r->get('/api/public/pengaturan',          [PengaturanController::class, 'index']);
    // Menyajikan file gambar unggahan secara aman (read-only, ada validasi path)
    $r->get('/api/media',                      [MediaController::class, 'show']);
};
