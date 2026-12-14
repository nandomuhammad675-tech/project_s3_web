<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\DataSiswaRepository;
use App\Repositories\KelasRepository;
use App\Repositories\RiwayatKelasRepository;
use App\Repositories\TahunAjaranRepository;
use App\Validators\SiswaValidator;

final class SiswaService
{
    private DataSiswaRepository $repo;

    public function __construct(?DataSiswaRepository $repo = null)
    {
        $this->repo = $repo ?? new DataSiswaRepository();
    }

    public function daftar(?string $q, ?string $status, array $p): array
    {
        return Pagination::hasil($this->repo->daftarAdmin($q, $status, $p['limit'], $p['offset']), $this->repo->totalAdmin($q, $status), $p);
    }

    public function detail(int $id): array
    {
        return $this->repo->detailAdmin($id) ?? throw HttpException::notFound('Siswa tidak ditemukan.');
    }

    /** Siswa baru (hasil PPDB atau pindahan) SELALU berstatus "baru" sampai ditempatkan ke kelas (FR-SISWA-03). */
    public function buat(array $in): array
    {
        $v = new Validasi($in);
        $d = SiswaValidator::bidang($v, true);
        if ($v->ada('status_siswa') && ($in['status_siswa'] ?? null) !== 'baru') {
            $v->error('status_siswa', 'Siswa baru selalu berstatus baru; status berubah otomatis saat ditempatkan.');
        }
        $v->selesai();

        $id = $this->repo->buat((string) $d['nama_siswa'], (string) $d['nisn_resmi'], $d['nama_wali'], $d['no_hp_wali']);
        return $this->detail($id);
    }

    /**
     * Impor massal siswa (dari berkas Excel yang dibaca klien). Tiap baris divalidasi seperti buat().
     * Mendukung penempatan kelas langsung (pada tahun ajaran aktif) lewat:
     * - $opsi['id_kelas']: kelas default untuk seluruh baris, dan/atau
     * - $baris['kelas'] / $baris['id_kelas']: kolom kelas per baris dari Excel (override default).
     * - $baris['nomor_absen'] atau $opsi['otomatis_absen'] (default true saat ditempatkan ke kelas).
     * Tiap baris dieksekusi dalam transaksi agar simpan siswa + penempatan bersifat atomik.
     *
     * @param array<int, mixed> $rows
     * @param array<string, mixed> $opsi
     * @return array{total:int, berhasil:int, ditempatkan:int, gagal:int, hasil:array<int, array<string, mixed>>}
     */
    public function impor(array $rows, array $opsi = []): array
    {
        if ($rows === []) {
            throw HttpException::unprocessable('Tidak ada baris data untuk diimpor.');
        }
        if (count($rows) > 500) {
            throw HttpException::unprocessable('Maksimal 500 baris per impor. Pecah berkas menjadi beberapa bagian.');
        }

        $tahunRepo   = new TahunAjaranRepository();
        $kelasRepo   = new KelasRepository();
        $riwayatRepo = new RiwayatKelasRepository();

        $aktif = $tahunRepo->aktif();
        $kelasById   = [];
        $kelasByNama = [];
        if ($aktif !== null) {
            foreach ($kelasRepo->daftar($aktif->idTahunAjaran, 200, 0) as $k) {
                $idK = (int) $k['id_kelas'];
                $kelasById[$idK] = $k;
                $kunci = self::normalisasiNamaKelas((string) ($k['nama_kelas'] ?? ''));
                if ($kunci !== '') {
                    $kelasByNama[$kunci] = $k;
                }
            }
        }

        // Validasi kelas default (opsional dari dropdown modal impor)
        $defaultKelas = null;
        $rawDefaultKelas = $opsi['id_kelas'] ?? null;
        if ($rawDefaultKelas !== null && $rawDefaultKelas !== '') {
            if ($aktif === null) {
                throw HttpException::unprocessable('Belum ada tahun ajaran aktif sehingga siswa tidak dapat langsung ditempatkan ke kelas.');
            }
            $idDef = (int) $rawDefaultKelas;
            if (!isset($kelasById[$idDef])) {
                throw HttpException::unprocessable('Kelas tujuan tidak ditemukan pada tahun ajaran aktif.', ['id_kelas' => 'Kelas bukan milik tahun ajaran aktif.']);
            }
            $defaultKelas = $kelasById[$idDef];
        }

        $otomatisAbsen = !array_key_exists('otomatis_absen', $opsi)
            || filter_var($opsi['otomatis_absen'], FILTER_VALIDATE_BOOLEAN);

        $terpakaiPerKelas = [];
        $nextPerKelas     = [];

        $hasil = [];
        $ok = 0;
        $ditempatkan = 0;
        $dalamBerkas = [];

        foreach (array_values($rows) as $i => $baris) {
            $no = $i + 1;
            if (!is_array($baris)) {
                $hasil[] = ['baris' => $no, 'status' => 'gagal', 'pesan' => 'Format baris tidak valid.'];
                continue;
            }
            $nisn = isset($baris['nisn_resmi']) ? trim((string) $baris['nisn_resmi']) : '';
            if ($nisn !== '' && isset($dalamBerkas[$nisn])) {
                $hasil[] = ['baris' => $no, 'status' => 'gagal', 'pesan' => 'NISN ganda dalam berkas (sama dengan baris ' . $dalamBerkas[$nisn] . ').'];
                continue;
            }

            // Tentukan kelas tujuan baris ini (prioritas: id_kelas baris -> nama kelas baris -> default dropdown)
            $targetKelas = $defaultKelas;
            $rawRowIdKelas = $baris['id_kelas'] ?? null;
            $rawRowNamaKelas = isset($baris['kelas']) ? trim((string) $baris['kelas']) : '';
            if ($rawRowIdKelas !== null && $rawRowIdKelas !== '') {
                $idRK = (int) $rawRowIdKelas;
                if (!isset($kelasById[$idRK])) {
                    $hasil[] = ['baris' => $no, 'status' => 'gagal', 'pesan' => 'Kelas tujuan tidak ditemukan pada tahun ajaran aktif.'];
                    continue;
                }
                $targetKelas = $kelasById[$idRK];
            } elseif ($rawRowNamaKelas !== '') {
                if ($aktif === null) {
                    $hasil[] = ['baris' => $no, 'status' => 'gagal', 'pesan' => 'Belum ada tahun ajaran aktif untuk menempatkan ke kelas "' . $rawRowNamaKelas . '".'];
                    continue;
                }
                $kunci = self::normalisasiNamaKelas($rawRowNamaKelas);
                if (!isset($kelasByNama[$kunci])) {
                    $hasil[] = ['baris' => $no, 'status' => 'gagal', 'pesan' => 'Kelas "' . $rawRowNamaKelas . '" tidak ditemukan pada tahun ajaran aktif.'];
                    continue;
                }
                $targetKelas = $kelasByNama[$kunci];
            }

            // Validasi nomor absen eksplisit di baris (opsional)
            $rawAbsen = $baris['nomor_absen'] ?? null;
            $absenEksplisit = null;
            if ($rawAbsen !== null && trim((string) $rawAbsen) !== '') {
                $strAbsen = trim((string) $rawAbsen);
                if (!ctype_digit($strAbsen) || (int) $strAbsen < 1 || (int) $strAbsen > 255) {
                    $hasil[] = ['baris' => $no, 'status' => 'gagal', 'pesan' => 'Nomor absen harus angka 1–255.'];
                    continue;
                }
                $absenEksplisit = (int) $strAbsen;
            }

            try {
                // Muat peta nomor absen terpakai untuk kelas target sekali saja
                $idTargetKelas = null;
                $nomorAbsen = null;
                if ($targetKelas !== null) {
                    $idTargetKelas = (int) $targetKelas['id_kelas'];
                    if (!isset($terpakaiPerKelas[$idTargetKelas])) {
                        $terpakaiPerKelas[$idTargetKelas] = $riwayatRepo->nomorAbsenTerpakai($idTargetKelas);
                        $nextPerKelas[$idTargetKelas] = $terpakaiPerKelas[$idTargetKelas] === []
                            ? 1
                            : (max(array_keys($terpakaiPerKelas[$idTargetKelas])) + 1);
                    }
                    if ($absenEksplisit !== null) {
                        if (isset($terpakaiPerKelas[$idTargetKelas][$absenEksplisit])) {
                            $hasil[] = [
                                'baris'  => $no,
                                'status' => 'gagal',
                                'pesan'  => 'Nomor absen ' . $absenEksplisit . ' sudah terpakai di kelas ' . $targetKelas['nama_kelas'] . '.',
                            ];
                            continue;
                        }
                        $nomorAbsen = $absenEksplisit;
                    } elseif ($otomatisAbsen) {
                        $nomorAbsen = RiwayatKelasService::cariNomorKosong(
                            $terpakaiPerKelas[$idTargetKelas],
                            $nextPerKelas[$idTargetKelas]
                        );
                    }
                }

                $in = [
                    'nama_siswa' => $baris['nama_siswa'] ?? null,
                    'nisn_resmi' => $nisn,
                    'nama_wali'  => ($baris['nama_wali'] ?? '') === '' ? null : $baris['nama_wali'],
                    'no_hp_wali' => ($baris['no_hp_wali'] ?? '') === '' ? null : $baris['no_hp_wali'],
                ];

                Database::transaksi(function () use ($in, $targetKelas, $idTargetKelas, $nomorAbsen, $riwayatRepo): void {
                    $v = new Validasi($in);
                    $d = SiswaValidator::bidang($v, true);
                    $v->selesai();

                    $idSiswa = $this->repo->buat(
                        (string) $d['nama_siswa'],
                        (string) $d['nisn_resmi'],
                        $d['nama_wali'],
                        $d['no_hp_wali']
                    );

                    if ($targetKelas !== null && $idTargetKelas !== null) {
                        $riwayatRepo->buat($idSiswa, $idTargetKelas, (int) $targetKelas['id_tahun_ajaran'], $nomorAbsen);
                        $this->repo->ubah($idSiswa, ['status_siswa' => 'aktif']);
                    }
                });

                $dalamBerkas[$nisn] = $no;
                $ok++;
                if ($targetKelas !== null && $idTargetKelas !== null) {
                    $ditempatkan++;
                    if ($nomorAbsen !== null) {
                        $terpakaiPerKelas[$idTargetKelas][$nomorAbsen] = true;
                        if ($nomorAbsen >= $nextPerKelas[$idTargetKelas]) {
                            $nextPerKelas[$idTargetKelas] = $nomorAbsen + 1;
                        }
                    }
                    $hasil[] = [
                        'baris'       => $no,
                        'status'      => 'berhasil',
                        'kelas'       => $targetKelas['nama_kelas'],
                        'nomor_absen' => $nomorAbsen,
                        'pesan'       => 'Tersimpan & ditempatkan di Kelas ' . $targetKelas['nama_kelas'] . ($nomorAbsen !== null ? ' (Absen ' . $nomorAbsen . ')' : '') . '.',
                    ];
                } else {
                    $hasil[] = ['baris' => $no, 'status' => 'berhasil', 'pesan' => 'Tersimpan (Status Baru).'];
                }
            } catch (HttpException $e) {
                $detail = $e->errors ? ' ' . implode(' ', array_map('strval', $e->errors)) : '';
                $pesan = $e->status === 409 ? 'NISN atau nomor absen sudah terdaftar.' : trim($e->getMessage() . $detail);
                $hasil[] = ['baris' => $no, 'status' => 'gagal', 'pesan' => $pesan];
            }
        }

        return [
            'total'       => count($rows),
            'berhasil'    => $ok,
            'ditempatkan' => $ditempatkan,
            'gagal'       => count($rows) - $ok,
            'hasil'       => $hasil,
        ];
    }

    /** Normalisasi nama kelas (mis. "Kelas 1 A" / "1a" -> "1a") untuk pencocokan kolom Excel. */
    private static function normalisasiNamaKelas(string $nama): string
    {
        $s = strtolower(trim($nama));
        $s = (string) preg_replace('/^kelas\s*/i', '', $s);
        return (string) preg_replace('/\s+/', '', $s);
    }

    /**
     * Ubah parsial. Satu-satunya perubahan status manual yang diizinkan: baru atau aktif menjadi "pindah"
     * (TDD §5.5). Status lain berubah otomatis oleh penempatan dan kenaikan kelas.
     */
    public function ubah(int $id, array $in): array
    {
        $siswa = $this->repo->cariById($id) ?? throw HttpException::notFound('Siswa tidak ditemukan.');

        $v = new Validasi($in);
        $d = SiswaValidator::bidang($v, false);
        $status = $v->enum('status_siswa', 'Status siswa', ['baru', 'aktif', 'lulus', 'pindah'], false);
        $v->selesai();

        if ($status !== null && $status !== $siswa->status) {
            if ($status !== 'pindah') {
                throw HttpException::unprocessable(
                    'Status hanya dapat diubah menjadi pindah. Status lain berubah otomatis oleh penempatan dan kenaikan kelas.',
                    ['status_siswa' => 'Hanya perubahan menjadi pindah yang diizinkan.']
                );
            }
            if (!in_array($siswa->status, ['baru', 'aktif'], true)) {
                throw HttpException::unprocessable(
                    'Hanya siswa berstatus baru atau aktif yang dapat ditandai pindah.',
                    ['status_siswa' => 'Status saat ini: ' . $siswa->status . '.']
                );
            }
            $d['status_siswa'] = 'pindah';
        }

        $this->repo->ubah($id, $d);
        return $this->detail($id);
    }

    /** Ditolak database (409) bila siswa sudah punya riwayat kelas atau data akademik; gunakan status. */
    public function hapus(int $id): void
    {
        $this->repo->cariById($id) ?? throw HttpException::notFound('Siswa tidak ditemukan.');
        $this->repo->hapus($id);
    }
}
