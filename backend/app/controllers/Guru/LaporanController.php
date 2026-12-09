<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Guru; // Namespace controller khusus role Guru (wali kelas)

use App\Core\Request; // Objek request HTTP masuk
use App\Exports\LaporanExporter; // Pembentuk workbook & pengirim unduhan file Excel (.xlsx)
use App\Helpers\Pagination; // Helper parsing query angka/pagination
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Repositories\MataPelajaranRepository; // Repository daftar mata pelajaran (dipakai helper internal)
use App\Repositories\RiwayatKelasRepository; // Repository daftar siswa aktif kelas (dipakai helper internal)
use App\Services\LaporanService; // Service penyusun data rekap absensi & nilai semester
use App\Validators\AkademikValidator; // Validator parameter query laporan (semester, tahun_ajaran, jenis, mapel, siswa)

final class LaporanController // Controller preview JSON dan ekspor Excel laporan semester kelas sendiri
{
    /** GET /api/guru/laporan?semester=&tahun_ajaran= : preview kelas sendiri; tahun ajaran selain aktif => 403. */
    public function index(Request $req): void // GET /api/guru/laporan -> kirim data preview laporan kelas guru dalam format JSON
    {
        ResponseHelper::success('OK', (new LaporanService())->untukGuru($req->get('guru'), AkademikValidator::laporan($req))); // Validasi query via AkademikValidator, ambil data via LaporanService::untukGuru(), balas 200 OK
    }

    /**
     * GET /api/guru/laporan/excel?semester=&tahun_ajaran=&jenis=&mapel=&siswa= : unduh XLSX kelas sendiri.
     * `mapel` (id mata pelajaran) dan `siswa` (id siswa) opsional: bila diisi, rekap nilai hanya memuat itu.
     */
    public function excel(Request $req): void // GET /api/guru/laporan/excel -> unduh file Excel (.xlsx) laporan semester kelas sendiri
    {
        $p = AkademikValidator::laporan($req); // Validasi query filter laporan (?semester=, ?tahun_ajaran=, ?jenis=, ?mapel=, ?siswa=)
        $laporan = (new LaporanService())->untukGuru($req->get('guru'), $p); // Kumpulkan data laporan khusus kelas milik $req->get('guru')

        LaporanExporter::kirim(LaporanExporter::buat($laporan, $p['jenis']), LaporanExporter::namaFile($laporan['meta'])); // Rakit workbook .xlsx lalu kirim langsung sebagai stream unduhan biner (bukan ResponseHelper JSON)
    }

    /**
     * Rekap nilai yang lengkap: tiap siswa aktif kelas x tiap mata pelajaran, urut nomor absen lalu nama mapel.
     * Kombinasi tanpa nilai tetap ditulis (sel nilai kosong), supaya laporan utuh.
     */
    private static function lengkapiNilai(array $laporan, int $idTahun, ?int $idMapel, ?int $idSiswa): array // Helper internal melengkapi matriks siswa x mapel agar kombinasi tanpa nilai tetap muncul
    {
        $mapel = array_map( // Ambil seluruh master mapel (maks 1000) dan ambil id + namanya
            static fn(array $m): array => ['id_mapel' => (int) $m['id_mapel'], 'nama_mapel' => (string) $m['nama_mapel']],
            (new MataPelajaranRepository())->daftar(1000, 0)
        );
        if ($idMapel !== null) { // Saring ke 1 mapel saja jika filter idMapel diberikan
            $mapel = array_values(array_filter($mapel, static fn(array $m): bool => $m['id_mapel'] === $idMapel));
        }

        $repoSiswa = new RiwayatKelasRepository(); // Repository untuk mengambil siswa aktif per kelas
        foreach ($laporan['kelas'] as &$k) { // Lengkapi array nilai pada tiap kelas dalam laporan
            $ada = []; // Indeks cepat nilai yang sudah ada: "id_siswa|id_mapel" => baris nilai
            foreach ($k['nilai'] as $r) {
                $ada[$r['id_siswa'] . '|' . $r['id_mapel']] = $r;
            }

            $baris = []; // Susun ulang daftar nilai lengkap (siswa aktif x mapel)
            foreach ($repoSiswa->siswaAktifKelas((int) $k['id_kelas'], $idTahun) as $s) { // Loop semua siswa aktif di kelas tersebut
                if ($idSiswa !== null && $s['id_siswa'] !== $idSiswa) { // Lewati siswa lain bila filter 1 siswa aktif
                    continue;
                }
                foreach ($mapel as $m) { // Untuk setiap mapel, pakai data nilai yang ada atau isi placeholder kosong
                    $baris[] = $ada[$s['id_siswa'] . '|' . $m['id_mapel']] ?? [
                        'id_siswa'    => $s['id_siswa'],
                        'nisn'        => $s['nisn_resmi'],
                        'nama_siswa'  => $s['nama_siswa'],
                        'nomor_absen' => $s['nomor_absen'],
                        'id_mapel'    => $m['id_mapel'],
                        'nama_mapel'  => $m['nama_mapel'],
                        'uh'          => [],
                        'asts'        => null,
                        'asas'        => null,
                    ];
                }
            }
            $k['nilai'] = $baris; // Ganti daftar nilai kelas dengan versi matriks lengkap
        }
        unset($k); // Lepas referensi loop

        return $laporan; // Kembalikan struktur laporan yang sudah dilengkapi
    }
}
