<?php
declare(strict_types=1);

namespace App\Controllers\Guru;

use App\Core\Request;
use App\Exports\LaporanExporter;
use App\Helpers\ResponseHelper;
use App\Services\LaporanService;
use App\Validators\AkademikValidator;

final class LaporanController
{
    /** GET /api/guru/laporan?semester=&tahun_ajaran=&kelas=&mapel=&siswa= */
    public function index(Request $req): void
    {
        ResponseHelper::success('OK', (new LaporanService())->untukGuru($req->get('guru'), AkademikValidator::laporan($req)));
    }

    /** GET /api/guru/laporan/excel?semester=&tahun_ajaran=&jenis=&kelas=&mapel=&siswa= */
    public function excel(Request $req): void
    {
        $g = $req->get('guru');
        $p = AkademikValidator::laporan($req);
        if (($g['tipe_guru'] ?? 'guru_kelas') === 'guru_mapel') {
            $p['jenis'] = 'nilai';
        }
        $laporan = (new LaporanService())->untukGuru($g, $p);

        LaporanExporter::kirim(LaporanExporter::buat($laporan, $p['jenis']), LaporanExporter::namaFile($laporan['meta']));
    }
}
