<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Helpers\Pagination;
use App\Exports\AkademikExporter;
use App\Exports\LaporanExporter;
use App\Helpers\ResponseHelper;
use App\Services\AkademikAdminService;
use App\Validators\AkademikValidator;

/**
 * Admin membaca data akademik Guru: HANYA GET (read-only). Rute tulis sengaja tidak ada.
 * Filter: id_tahun_ajaran (default aktif), id_kelas, id_siswa, semester, + khusus tiap jenis (lihat AkademikValidator).
 */
// Controller Admin (read-only/GET saja) untuk memantau data akademik Guru (absensi, nilai, disiplin) & ekspor Excel
final class AkademikController
{
    public function absensi(Request $req): void // GET /api/admin/akademik/absensi (daftar absensi dengan filter query)
    {
        $this->daftar($req, 'absensi'); // Teruskan ke helper daftar untuk jenis 'absensi'
    }

    public function nilai(Request $req): void // GET /api/admin/akademik/nilai (daftar nilai dengan filter query)
    {
        $this->daftar($req, 'nilai'); // Teruskan ke helper daftar untuk jenis 'nilai'
    }

    public function disiplin(Request $req): void // GET /api/admin/akademik/disiplin (daftar catatan disiplin dengan filter query)
    {
        $this->daftar($req, 'disiplin'); // Teruskan ke helper daftar untuk jenis 'disiplin'
    }

    // Helper internal: validasi filter query $req + paginasi, ambil data dari AkademikAdminService, lalu balas 200 OK
    private function daftar(Request $req, string $jenis): void
    {
        ResponseHelper::success('OK', (new AkademikAdminService())->daftar( // Panggil AkademikAdminService::daftar() & balas JSON 200 OK
            $jenis, AkademikValidator::filter($req, $jenis), Pagination::dari($req) // Validasi query filter $req + baca page/per_page
        ));
    }

    public function absensiExcel(Request $req): void // GET /api/admin/akademik/absensi/excel (unduh rekap absensi .xlsx)
    {
        $this->excel($req, 'absensi'); // Teruskan ke helper ekspor Excel jenis 'absensi'
    }

    public function nilaiExcel(Request $req): void // GET /api/admin/akademik/nilai/excel (unduh rekap nilai .xlsx)
    {
        $this->excel($req, 'nilai'); // Teruskan ke helper ekspor Excel jenis 'nilai'
    }

    public function disiplinExcel(Request $req): void // GET /api/admin/akademik/disiplin/excel (unduh rekap disiplin .xlsx)
    {
        $this->excel($req, 'disiplin'); // Teruskan ke helper ekspor Excel jenis 'disiplin'
    }

    /** GET /api/admin/akademik/{jenis}/excel?{filter yang sama dengan daftar}: unduh XLSX; sheet per kelas (nilai: per mapel per kelas). */
    private function excel(Request $req, string $jenis): void // Helper internal pembuat & pengirim file unduhan Excel (.xlsx)
    {
        $f = AkademikValidator::filter($req, $jenis); // Validasi & ambil parameter filter dari query string $req
        $hasil = (new AkademikAdminService())->untukExcel($jenis, $f); // Ambil seluruh baris data + info tahun ajaran dari AkademikAdminService
        $tahun = $hasil['tahun']; // Objek tahun ajaran yang sedang diekspor

        // Susun teks keterangan ringkas (tahun ajaran, semester, rentang tanggal) untuk header sheet Excel
        $ket = 'Tahun Ajaran ' . $tahun->namaTahun
            . (($f['semester'] ?? null) ? ' | Semester ' . ucfirst((string) $f['semester']) : '')
            . (($f['dari'] ?? null) ? ' | Dari ' . $f['dari'] : '')
            . (($f['sampai'] ?? null) ? ' | Sampai ' . $f['sampai'] : '');
        // Susun metadata informasi ekspor (ditampilkan di bagian ringkasan Excel)
        $info = [
            'keterangan' => $ket,
            'baris' => [
                ['Sekolah', (string) \App\Core\Config::env('SCHOOL_NAME', 'SDN Kedungsari 1')],
                ['Tahun Ajaran', $tahun->namaTahun],
                ['Semester', ($f['semester'] ?? null) ? ucfirst((string) $f['semester']) : 'Semua'],
                ['Jumlah baris data', (string) count($hasil['rows'])],
                ['Tanggal ekspor', (new \DateTimeImmutable('now'))->format('Y-m-d H:i')],
            ],
        ];
        $nama = preg_replace('/[^A-Za-z0-9_-]+/', '-', 'data-' . $jenis . '-' . $tahun->namaTahun) . '.xlsx'; // Sanitasi nama berkas unduhan .xlsx
        LaporanExporter::kirim(AkademikExporter::buat($jenis, $info, $hasil['rows']), $nama); // Bangun workbook via AkademikExporter & kirim stream download Excel
    }
}
