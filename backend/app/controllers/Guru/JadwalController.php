<?php
declare(strict_types=1);

namespace App\Controllers\Guru;

use App\Core\HttpException;
use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\JadwalService;
use App\Services\SlotJamService;
use App\Validators\JadwalValidator;

/** Jadwal pelajaran untuk Guru (READ-ONLY; pengelolaan jadwal dilakukan Admin). */
final class JadwalController
{
    /** GET /api/guru/jadwal?semester=ganjil|genap&hari=senin..sabtu (opsional) */
    public function index(Request $req): void
    {
        $semester = $req->query('semester');
        $hari     = $req->query('hari');
        if ($semester !== null && $semester !== '' && !in_array($semester, ['ganjil', 'genap'], true)) {
            throw HttpException::badRequest('Parameter semester harus ganjil atau genap.');
        }
        if ($hari !== null && $hari !== '' && !in_array($hari, JadwalValidator::HARI, true)) {
            throw HttpException::badRequest('Parameter hari harus salah satu dari: ' . implode(', ', JadwalValidator::HARI) . '.');
        }

        $hasil = (new JadwalService())->daftarGuru(
            $req->get('guru'),
            ($semester === null || $semester === '') ? null : (string) $semester,
            ($hari === null || $hari === '') ? null : (string) $hari,
            Pagination::dari($req, 200, 500)
        );
        ResponseHelper::success('OK', $hasil);
    }

    public function show(Request $req): void
    {
        ResponseHelper::success('OK', (new JadwalService())->detailGuru($req->get('guru'), $req->id()));
    }

    /** GET /api/guru/slot-jam : daftar master slot JP + istirahat (read-only). */
    public function slots(Request $req): void
    {
        ResponseHelper::success('OK', (new SlotJamService())->daftar(true));
    }
}
