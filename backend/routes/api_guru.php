<?php
declare(strict_types=1);

use App\Controllers\Guru\AbsensiController;
use App\Controllers\Guru\DasborController;
use App\Controllers\Guru\DisiplinController;
use App\Controllers\Guru\JadwalController;
use App\Controllers\Guru\LaporanController;
use App\Controllers\Guru\MapelController;
use App\Controllers\Guru\NilaiController;
use App\Controllers\Guru\PiketController;
use App\Controllers\Guru\ProfileController;
use App\Controllers\Guru\SiswaController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\GuruMiddleware;

return static function (Router $r): void {
    // Khusus Guru Kelas (Wali Kelas) dengan kelas aktif: Absensi, Piket, Kedisiplinan
    $wali = [[AuthMiddleware::class, 'guru'], [GuruMiddleware::class, 'wali']];
    // Guru Kelas (punya kelas) ATAU Guru Mapel (punya mapel): Jadwal (read-only), Nilai, Mapel, Siswa, Kelas, Laporan
    $pengajar = [[AuthMiddleware::class, 'guru'], [GuruMiddleware::class, 'pengajar']];
    // Semua akun guru (termasuk Kepsek/Staf/belum dapat kelas) untuk /me
    $opsional = [[AuthMiddleware::class, 'guru'], [GuruMiddleware::class, 'opsional']];

    $r->get('/api/guru/me',       [ProfileController::class, 'me'],   $opsional);
    $r->get('/api/guru/kelas',    [SiswaController::class, 'kelas'],  $pengajar);
    $r->get('/api/guru/siswa',    [SiswaController::class, 'index'],  $pengajar);
    $r->get('/api/guru/mapel',    [MapelController::class, 'index'],  $pengajar);

    // Jadwal pelajaran: READ-ONLY untuk Guru (dikelola Admin memakai master slot JP)
    $r->get('/api/guru/slot-jam',      [JadwalController::class, 'slots'], $pengajar);
    $r->get('/api/guru/jadwal',        [JadwalController::class, 'index'], $pengajar);
    $r->get('/api/guru/jadwal/{id}',   [JadwalController::class, 'show'],  $pengajar);

    // Piket kebersihan: khusus Wali Kelas
    $r->get('/api/guru/piket',          [PiketController::class, 'index'],   $wali);
    $r->post('/api/guru/piket',         [PiketController::class, 'store'],   $wali);
    $r->get('/api/guru/piket/{id}',     [PiketController::class, 'show'],    $wali);
    $r->put('/api/guru/piket/{id}',     [PiketController::class, 'update'],  $wali);
    $r->delete('/api/guru/piket/{id}',  [PiketController::class, 'destroy'], $wali);

    // Absensi harian & dasbor: khusus Wali Kelas
    $r->get('/api/guru/absensi',         [AbsensiController::class, 'index'],  $wali);
    $r->post('/api/guru/absensi',        [AbsensiController::class, 'store'],  $wali);
    $r->put('/api/guru/absensi/{id}',    [AbsensiController::class, 'update'], $wali);
    $r->get('/api/guru/dasbor/absensi',  [DasborController::class, 'absensi'], $wali);

    // Nilai: Guru Kelas (mapel guru_kelas saja utk input/ubah/hapus; lihat semua) & Guru Mapel (mapelnya lintas kelas 1-6)
    $r->get('/api/guru/nilai',          [NilaiController::class, 'index'],   $pengajar);
    $r->post('/api/guru/nilai',         [NilaiController::class, 'store'],   $pengajar);
    $r->get('/api/guru/nilai/{id}',     [NilaiController::class, 'show'],    $pengajar);
    $r->put('/api/guru/nilai/{id}',     [NilaiController::class, 'update'],  $pengajar);
    $r->delete('/api/guru/nilai/{id}',  [NilaiController::class, 'destroy'], $pengajar);

    // Kedisiplinan: khusus Wali Kelas (tanpa DELETE)
    $r->get('/api/guru/disiplin',        [DisiplinController::class, 'index'],  $wali);
    $r->post('/api/guru/disiplin',       [DisiplinController::class, 'store'],  $wali);
    $r->get('/api/guru/disiplin/{id}',   [DisiplinController::class, 'show'],   $wali);
    $r->put('/api/guru/disiplin/{id}',   [DisiplinController::class, 'update'], $wali);

    // Laporan: Guru Kelas (kelasnya, absensi + semua nilai) & Guru Mapel (mapelnya lintas kelas, khusus nilai)
    $r->get('/api/guru/laporan',        [LaporanController::class, 'index'], $pengajar);
    $r->get('/api/guru/laporan/excel',  [LaporanController::class, 'excel'], $pengajar);
};
