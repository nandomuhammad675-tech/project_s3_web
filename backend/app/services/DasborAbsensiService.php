<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\HariLiburRepository;
use App\Repositories\JurnalAbsenKelasRepository;
use App\Repositories\KelasRepository;
use App\Repositories\TahunAjaranRepository;

/** Status absensi kelas per tanggal: libur, sudah, atau belum (FR-ABS-10/11). Hanya baca. */
// Peran service: hitung & tampilkan status absensi harian (read-only) untuk dasbor Guru maupun Admin.
final class DasborAbsensiService
{
    private HariLiburRepository $libur;
    private JurnalAbsenKelasRepository $jurnal;

    public function __construct()
    {
        $this->libur  = new HariLiburRepository();
        $this->jurnal = new JurnalAbsenKelasRepository();
    }

    /** Urutan: Minggu/libur => "libur"; ada penanda jurnal => "sudah"; selain itu "belum". */
    public function statusKelas(int $idKelas, int $idTahun, string $tanggal): string // Tentukan status 1 kelas pada 1 tanggal
    {
        if ((new \DateTimeImmutable($tanggal))->format('N') === '7') { // Format 'N': 7 = Minggu (libur); 1-6 (Senin-Sabtu) efektif
            return 'libur';
        }
        if ($this->libur->liburUntukKelas($tanggal, $idKelas) !== null) { // Cek apakah tanggal masuk hari libur umum / khusus kelas ini
            return 'libur';
        }
        // Cek apakah sudah ada tanda jurnal absensi kelas untuk tanggal tersebut
        return $this->jurnal->sudahDiabsen($idKelas, $idTahun, $tanggal) ? 'sudah' : 'belum';
    }

    public function untukGuru(array $g, string $tanggal): array // Dasbor absensi khusus Guru: terkunci ke kelas miliknya ($g)
    {
        return [
            'tanggal'    => $tanggal,
            'id_kelas'   => $g['id_kelas'], // Diambil dari konteks GuruMiddleware, bukan dari input user
            'nama_kelas' => $g['nama_kelas'],
            'status'     => $this->statusKelas((int) $g['id_kelas'], (int) $g['id_tahun_ajaran'], $tanggal),
        ];
    }

    /** Seluruh kelas pada tahun ajaran aktif. Kelas tanpa baris jurnal dianggap "belum". */
    public function untukAdmin(string $tanggal): array // Dasbor absensi Admin: pantau semua kelas di tahun ajaran aktif
    {
        $tahun = (new TahunAjaranRepository())->aktif(); // Ambil tahun ajaran aktif saat ini
        if ($tahun === null) {
            // Jika belum ada tahun ajaran aktif, kembalikan ringkasan nol tanpa error
            return ['tanggal' => $tanggal, 'tahun_ajaran' => null, 'ringkasan' => ['sudah' => 0, 'belum' => 0, 'libur' => 0], 'items' => []];
        }

        $ringkasan = ['sudah' => 0, 'belum' => 0, 'libur' => 0]; // Counter total per status
        $items = [];
        // Iterasi seluruh kelas (batas 200) pada tahun ajaran aktif untuk dihitung statusnya
        foreach ((new KelasRepository())->daftar($tahun->idTahunAjaran, 200, 0) as $k) {
            $status = $this->statusKelas((int) $k['id_kelas'], $tahun->idTahunAjaran, $tanggal);
            $ringkasan[$status]++; // Tambah hitungan ringkasan sesuai status kelas
            $items[] = [
                'id_kelas'       => $k['id_kelas'],
                'nama_kelas'     => $k['nama_kelas'],
                'tingkat_kelas'  => $k['tingkat_kelas'],
                'nama_guru_wali' => $k['nama_guru_wali'],
                'status'         => $status,
            ];
        }
        return ['tanggal' => $tanggal, 'tahun_ajaran' => $tahun->namaTahun, 'ringkasan' => $ringkasan, 'items' => $items];
    }
}
