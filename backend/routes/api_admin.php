<?php
declare(strict_types=1);

use App\Controllers\Admin\AkademikController;
use App\Controllers\Admin\AkunController;
use App\Controllers\Admin\DasborController;
use App\Controllers\Admin\EkstrakurikulerController;
use App\Controllers\Admin\EventController;
use App\Controllers\Admin\GaleriController;
use App\Controllers\Admin\GuruController;
use App\Controllers\Admin\GuruEkskulController;
use App\Controllers\Admin\HariLiburController;
use App\Controllers\Admin\JadwalController;
use App\Controllers\Admin\KelasController;
use App\Controllers\Admin\KenaikanKelasController;
use App\Controllers\Admin\LaporanController;
use App\Controllers\Admin\MadingController;
use App\Controllers\Admin\MapelController;
use App\Controllers\Admin\PengaturanController;
use App\Controllers\Admin\ProgramPembiasaanController;
use App\Controllers\Admin\RiwayatKelasController;
use App\Controllers\Admin\SiswaController;
use App\Controllers\Admin\SlotJamController;
use App\Controllers\Admin\TahunAjaranController;
use App\Controllers\Admin\UploadController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;

return static function (Router $r): void {
    $admin = [[AuthMiddleware::class, 'admin']];   // semua rute di sini hanya untuk role admin

    // Akun internal. Tidak ada DELETE akun.
    $r->get('/api/admin/akun',                [AkunController::class, 'index'],         $admin);
    $r->post('/api/admin/akun',               [AkunController::class, 'store'],         $admin);
    $r->put('/api/admin/akun/{id}/status',    [AkunController::class, 'ubahStatus'],    $admin);
    $r->put('/api/admin/akun/{id}/password',  [AkunController::class, 'resetPassword'], $admin);

    // Tahun ajaran
    $r->get('/api/admin/tahun-ajaran',                 [TahunAjaranController::class, 'index'],    $admin);
    $r->post('/api/admin/tahun-ajaran',                [TahunAjaranController::class, 'store'],    $admin);
    $r->get('/api/admin/tahun-ajaran/{id}',            [TahunAjaranController::class, 'show'],     $admin);
    $r->put('/api/admin/tahun-ajaran/{id}',            [TahunAjaranController::class, 'update'],   $admin);
    $r->delete('/api/admin/tahun-ajaran/{id}',         [TahunAjaranController::class, 'destroy'],  $admin);
    $r->put('/api/admin/tahun-ajaran/{id}/aktifkan',   [TahunAjaranController::class, 'aktifkan'], $admin);

    // Kenaikan kelas
    $r->post('/api/admin/kenaikan-kelas',      [KenaikanKelasController::class, 'store'], $admin);
    $r->get('/api/admin/kenaikan-kelas/log',   [KenaikanKelasController::class, 'log'],   $admin);

    // Mata pelajaran (kategori wajib/pilihan, pengampu guru_kelas/guru_mapel, tingkat berlaku 1-6)
    $r->get('/api/admin/mapel',          [MapelController::class, 'index'],   $admin);
    $r->post('/api/admin/mapel',         [MapelController::class, 'store'],   $admin);
    $r->get('/api/admin/mapel/{id}',     [MapelController::class, 'show'],    $admin);
    $r->put('/api/admin/mapel/{id}',     [MapelController::class, 'update'],  $admin);
    $r->delete('/api/admin/mapel/{id}',  [MapelController::class, 'destroy'], $admin);

    // Master Slot Jam Pelajaran (JP 1..terakhir + Istirahat) & Jadwal Pelajaran (dikelola Admin)
    $r->get('/api/admin/slot-jam',          [SlotJamController::class, 'index'],   $admin);
    $r->post('/api/admin/slot-jam',         [SlotJamController::class, 'store'],   $admin);
    $r->get('/api/admin/slot-jam/{id}',     [SlotJamController::class, 'show'],    $admin);
    $r->put('/api/admin/slot-jam/{id}',     [SlotJamController::class, 'update'],  $admin);
    $r->delete('/api/admin/slot-jam/{id}',  [SlotJamController::class, 'destroy'], $admin);

    $r->put('/api/admin/jadwal/sel',      [JadwalController::class, 'simpanSel'], $admin);
    $r->get('/api/admin/jadwal',          [JadwalController::class, 'index'],     $admin);
    $r->post('/api/admin/jadwal',         [JadwalController::class, 'store'],     $admin);
    $r->get('/api/admin/jadwal/{id}',     [JadwalController::class, 'show'],      $admin);
    $r->put('/api/admin/jadwal/{id}',     [JadwalController::class, 'update'],    $admin);
    $r->delete('/api/admin/jadwal/{id}',  [JadwalController::class, 'destroy'],   $admin);

    // Hari libur (+ kelas target)
    $r->get('/api/admin/hari-libur',          [HariLiburController::class, 'index'],   $admin);
    $r->post('/api/admin/hari-libur',         [HariLiburController::class, 'store'],   $admin);
    $r->get('/api/admin/hari-libur/{id}',     [HariLiburController::class, 'show'],    $admin);
    $r->put('/api/admin/hari-libur/{id}',     [HariLiburController::class, 'update'],  $admin);
    $r->delete('/api/admin/hari-libur/{id}',  [HariLiburController::class, 'destroy'], $admin);

    // Guru (+ akun internalnya)
    $r->get('/api/admin/guru',          [GuruController::class, 'index'],   $admin);
    $r->post('/api/admin/guru',         [GuruController::class, 'store'],   $admin);
    $r->get('/api/admin/guru/{id}',     [GuruController::class, 'show'],    $admin);
    $r->put('/api/admin/guru/{id}',     [GuruController::class, 'update'],  $admin);
    $r->delete('/api/admin/guru/{id}',  [GuruController::class, 'destroy'], $admin);

    // Kelas (per tahun ajaran)
    $r->get('/api/admin/kelas',          [KelasController::class, 'index'],   $admin);
    $r->post('/api/admin/kelas',         [KelasController::class, 'store'],   $admin);
    $r->get('/api/admin/kelas/{id}',     [KelasController::class, 'show'],    $admin);
    $r->put('/api/admin/kelas/{id}',     [KelasController::class, 'update'],  $admin);
    $r->delete('/api/admin/kelas/{id}',  [KelasController::class, 'destroy'], $admin);

    // Siswa
    $r->get('/api/admin/siswa',          [SiswaController::class, 'index'],   $admin);
    $r->post('/api/admin/siswa',         [SiswaController::class, 'store'],   $admin);
    $r->post('/api/admin/siswa/impor',   [SiswaController::class, 'impor'],   $admin);
    $r->get('/api/admin/siswa/{id}',     [SiswaController::class, 'show'],    $admin);
    $r->put('/api/admin/siswa/{id}',     [SiswaController::class, 'update'],  $admin);
    $r->delete('/api/admin/siswa/{id}',  [SiswaController::class, 'destroy'], $admin);

    // Penempatan siswa ke kelas (riwayat kelas) — mendukung satuan & massal
    $r->get('/api/admin/riwayat-kelas',          [RiwayatKelasController::class, 'index'],       $admin);
    $r->post('/api/admin/riwayat-kelas/massal',  [RiwayatKelasController::class, 'storeMassal'], $admin);
    $r->post('/api/admin/riwayat-kelas',         [RiwayatKelasController::class, 'store'],       $admin);
    $r->get('/api/admin/riwayat-kelas/{id}',     [RiwayatKelasController::class, 'show'],        $admin);
    $r->put('/api/admin/riwayat-kelas/{id}',     [RiwayatKelasController::class, 'update'],      $admin);
    $r->delete('/api/admin/riwayat-kelas/{id}',  [RiwayatKelasController::class, 'destroy'],     $admin);

    // Dasbor status absensi seluruh kelas (read-only)
    $r->get('/api/admin/dasbor/absensi', [DasborController::class, 'absensi'], $admin);

    // Konten website & pengaturan penuh
    $r->post('/api/admin/upload', [UploadController::class, 'store'], $admin);

    $r->get('/api/admin/ekstrakurikuler',          [EkstrakurikulerController::class, 'index'],   $admin);
    $r->post('/api/admin/ekstrakurikuler',         [EkstrakurikulerController::class, 'store'],   $admin);
    $r->get('/api/admin/ekstrakurikuler/{id}',     [EkstrakurikulerController::class, 'show'],    $admin);
    $r->put('/api/admin/ekstrakurikuler/{id}',     [EkstrakurikulerController::class, 'update'],  $admin);
    $r->delete('/api/admin/ekstrakurikuler/{id}',  [EkstrakurikulerController::class, 'destroy'], $admin);

    $r->get('/api/admin/guru-ekskul',          [GuruEkskulController::class, 'index'],   $admin);
    $r->post('/api/admin/guru-ekskul',         [GuruEkskulController::class, 'store'],   $admin);
    $r->delete('/api/admin/guru-ekskul/{id}',  [GuruEkskulController::class, 'destroy'], $admin);

    $r->get('/api/admin/event',          [EventController::class, 'index'],   $admin);
    $r->post('/api/admin/event',         [EventController::class, 'store'],   $admin);
    $r->get('/api/admin/event/{id}',     [EventController::class, 'show'],    $admin);
    $r->put('/api/admin/event/{id}',     [EventController::class, 'update'],  $admin);
    $r->delete('/api/admin/event/{id}',  [EventController::class, 'destroy'], $admin);

    $r->get('/api/admin/galeri',          [GaleriController::class, 'index'],   $admin);
    $r->post('/api/admin/galeri',         [GaleriController::class, 'store'],   $admin);
    $r->get('/api/admin/galeri/{id}',     [GaleriController::class, 'show'],    $admin);
    $r->put('/api/admin/galeri/{id}',     [GaleriController::class, 'update'],  $admin);
    $r->delete('/api/admin/galeri/{id}',  [GaleriController::class, 'destroy'], $admin);

    $r->get('/api/admin/mading',          [MadingController::class, 'index'],   $admin);
    $r->post('/api/admin/mading',         [MadingController::class, 'store'],   $admin);
    $r->get('/api/admin/mading/{id}',     [MadingController::class, 'show'],    $admin);
    $r->put('/api/admin/mading/{id}',     [MadingController::class, 'update'],  $admin);
    $r->delete('/api/admin/mading/{id}',  [MadingController::class, 'destroy'], $admin);

    $r->get('/api/admin/program-pembiasaan',       [ProgramPembiasaanController::class, 'index'],  $admin);
    $r->get('/api/admin/program-pembiasaan/{id}',  [ProgramPembiasaanController::class, 'show'],   $admin);
    $r->put('/api/admin/program-pembiasaan/{id}',  [ProgramPembiasaanController::class, 'update'], $admin);

    // Pengaturan website publik lengkap (Maintenance, Kontak, Profil, PPDB, Video)
    $r->get('/api/admin/pengaturan',  [PengaturanController::class, 'show'],   $admin);
    $r->put('/api/admin/pengaturan',  [PengaturanController::class, 'update'], $admin);

    // Data akademik Guru: HANYA GET (read-only)
    $r->get('/api/admin/akademik/absensi/excel',  [AkademikController::class, 'absensiExcel'],  $admin);
    $r->get('/api/admin/akademik/nilai/excel',    [AkademikController::class, 'nilaiExcel'],    $admin);
    $r->get('/api/admin/akademik/disiplin/excel', [AkademikController::class, 'disiplinExcel'], $admin);
    $r->get('/api/admin/akademik/absensi',   [AkademikController::class, 'absensi'],  $admin);
    $r->get('/api/admin/akademik/nilai',     [AkademikController::class, 'nilai'],    $admin);
    $r->get('/api/admin/akademik/disiplin',  [AkademikController::class, 'disiplin'], $admin);

    // Laporan semester
    $r->get('/api/admin/laporan',        [LaporanController::class, 'index'], $admin);
    $r->get('/api/admin/laporan/excel',  [LaporanController::class, 'excel'], $admin);
};
