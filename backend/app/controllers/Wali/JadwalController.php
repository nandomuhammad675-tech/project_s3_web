<?php
declare(strict_types=1);

namespace App\Controllers\Wali;

use App\Core\HttpException;
use App\Core\Request;
use App\Helpers\ResponseHelper;
use App\Services\WaliService;
use App\Validators\JadwalValidator;

final class JadwalController
{
    /** GET /api/wali/jadwal?semester=ganjil|genap&hari=senin..sabtu (opsional) */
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
        $wali = $req->get('wali');
        ResponseHelper::success('OK', (new WaliService())->jadwal(
            (int) $wali['id_siswa'],
            ($semester === null || $semester === '') ? null : (string) $semester,
            ($hari === null || $hari === '') ? null : (string) $hari
        ));
    }
}
