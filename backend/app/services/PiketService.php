<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Helpers\Validasi;
use App\Repositories\JadwalPiketRepository;
use App\Repositories\PiketSiswaRepository;
use App\Repositories\RiwayatKelasRepository;
use App\Validators\PiketValidator;

// Service CRUD jadwal piket kebersihan kelas oleh Guru (scope terkunci ke kelas & tahun ajaran aktif Guru).
/**
 * CRUD piket kebersihan kelas oleh Guru (FR-PWA-GURU-02): satu piket per kelas per hari, berisi siswa bertugas.
 * Piket berulang per hari (bukan per tanggal). Siswa harus siswa AKTIF di kelas Guru sendiri.
 */
final class PiketService
{
    private JadwalPiketRepository $repo;
    private PiketSiswaRepository $siswaPiket;
    private RiwayatKelasRepository $riwayat;

    public function __construct()
    {
        $this->repo       = new JadwalPiketRepository();
        $this->siswaPiket = new PiketSiswaRepository();
        $this->riwayat    = new RiwayatKelasRepository();
    }

    // Ambil daftar semua jadwal piket di kelas Guru beserta daftar siswa bertugas pada tiap hari.
    public function daftar(array $g): array
    {
        $rows  = $this->repo->daftar((int) $g['id_kelas'], (int) $g['id_tahun_ajaran']);
        $siswa = $this->siswaPiket->untuk(array_map(static fn(array $r): int => $r['id_piket'], $rows));
        $items = array_map(static function (array $r) use ($siswa): array {
            $r['siswa'] = $siswa[$r['id_piket']] ?? [];
            return $r;
        }, $rows);
        return ['items' => $items, 'total' => count($items)];
    }

    // Ambil detail 1 jadwal piket milik kelas Guru; lempar 404 jika tidak ada atau milik kelas lain.
    public function detail(array $g, int $id): array
    {
        $r = $this->repo->cari($id, (int) $g['id_kelas'], (int) $g['id_tahun_ajaran'])
            ?? throw HttpException::notFound('Jadwal piket tidak ditemukan.');
        $r['siswa'] = $this->siswaPiket->untuk([$id])[$id] ?? [];
        return $r;
    }

    // Buat jadwal piket baru: validasi input (422), cek siswa aktif kelas (422), cek hari duplikat (409), simpan atomik.
    public function buat(array $g, array $in): array
    {
        $v = new Validasi($in);
        $d = PiketValidator::bidang($v, true);
        $v->selesai();

        $ids = $d['id_siswa'] ?? [];
        $this->periksaSiswa($g, $ids);
        $this->periksaHari($g, (string) $d['hari'], null);

        // Transaksi DB agar pembuatan jadwal piket dan relasi siswa bertugas tersimpan bersamaan (rollback jika gagal).
        $id = Database::transaksi(function () use ($g, $d, $ids): int {
            $id = $this->repo->buat((int) $g['id_kelas'], (int) $g['id_tahun_ajaran'], (string) $d['hari'], $d['keterangan'], (int) $g['id_guru']);
            $this->siswaPiket->ganti($id, $ids);
            return $id;
        });

        return $this->detail($g, (int) $id);
    }

    // Ubah parsial jadwal piket: cek milik kelas (404), validasi hari ganda (409) & siswa aktif (422), simpan atomik.
    /** Ubah parsial: hari, keterangan, dan/atau daftar siswa (id_siswa dikirim = menggantikan seluruh daftar). */
    public function ubah(array $g, int $id, array $in): array
    {
        $this->detail($g, $id);

        $v = new Validasi($in);
        $d = PiketValidator::bidang($v, false);
        $v->selesai();

        if (isset($d['hari'])) {
            $this->periksaHari($g, (string) $d['hari'], $id);
        }
        $ids = $d['id_siswa'] ?? null;
        if ($ids !== null) {
            $this->periksaSiswa($g, $ids);
        }

        // Transaksi DB: ubah kolom piket (catat guru penetap) dan ganti daftar siswa jika id_siswa dikirim.
        Database::transaksi(function () use ($g, $id, $d, $ids): void {
            $kolom = array_intersect_key($d, ['hari' => 1, 'keterangan' => 1]);
            $kolom['id_guru_penetap'] = (int) $g['id_guru'];
            $this->repo->ubah($id, $kolom);
            if ($ids !== null) {
                $this->siswaPiket->ganti($id, $ids);
            }
        });

        return $this->detail($g, $id);
    }

    // Hapus jadwal piket kelas sendiri (404 jika tidak ditemukan/bukan milik kelasnya); siswa piket ikut terhapus.
    /** Jadwal piket bukan data akademik: Guru pemilik kelas boleh menghapusnya; siswa bertugas ikut terhapus. */
    public function hapus(array $g, int $id): void
    {
        $this->detail($g, $id);
        $this->repo->hapus($id);
    }

    // Aturan unik: 1 kelas hanya boleh punya 1 jadwal piket per hari pada tahun ajaran berjalan (409 jika ganda).
    private function periksaHari(array $g, string $hari, ?int $kecuali): void
    {
        if ($this->repo->adaHari((int) $g['id_kelas'], (int) $g['id_tahun_ajaran'], $hari, $kecuali)) {
            throw HttpException::conflict('Sudah ada jadwal piket untuk hari ' . $hari . '. Ubah jadwal yang ada.');
        }
    }

    // Validasi keanggotaan: semua id_siswa harus berstatus aktif di kelas Guru ini (422 jika ada siswa tidak valid).
    /** Semua id harus siswa AKTIF pada kelas Guru ini (siswa kelas lain, baru, lulus, atau pindah ditolak). */
    private function periksaSiswa(array $g, array $ids): void
    {
        if (!$ids) {
            return;
        }
        $boleh = array_column($this->riwayat->siswaAktifKelas((int) $g['id_kelas'], (int) $g['id_tahun_ajaran']), 'id_siswa');
        $tolak = array_values(array_diff($ids, $boleh));
        if ($tolak) {
            throw HttpException::unprocessable(
                'Sebagian siswa bukan siswa aktif di kelas Anda.',
                ['id_siswa' => 'Tidak valid: ' . implode(', ', $tolak)]
            );
        }
    }
}
