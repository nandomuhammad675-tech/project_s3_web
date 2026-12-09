<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Helpers\Validasi;
use App\Repositories\AbsensiSiswaRepository;
use App\Repositories\HariLiburRepository;
use App\Repositories\JurnalAbsenKelasRepository;
use App\Repositories\RiwayatKelasRepository;
use App\Validators\AbsensiValidator;

/**
 * Absensi harian kelas sendiri. id_kelas, id_tahun_ajaran, semester (dari semester_aktif), dan id_guru diisi SERVER
 * dari konteks Guru ($g), bukan dari input (FR-ABS-08).
 */
final class AbsensiService
{
    private AbsensiSiswaRepository $repo;
    private JurnalAbsenKelasRepository $jurnal;
    private HariLiburRepository $libur;
    private RiwayatKelasRepository $riwayat;
    private DasborAbsensiService $dasbor;

    public function __construct()
    {
        $this->repo    = new AbsensiSiswaRepository();
        $this->jurnal  = new JurnalAbsenKelasRepository();
        $this->libur   = new HariLiburRepository();
        $this->riwayat = new RiwayatKelasRepository();
        $this->dasbor  = new DasborAbsensiService();
    }

    /** Daftar siswa aktif + status absensi pada tanggal ini, beserta status kelas (sudah/belum/libur). */
    public function lihat(array $g, string $tanggal): array // $g = konteks aman dari GuruMiddleware
    {
        return [
            'tanggal'      => $tanggal, // Tanggal yang diminta
            'status_kelas' => $this->dasbor->statusKelas((int) $g['id_kelas'], (int) $g['id_tahun_ajaran'], $tanggal), // sudah / belum / libur
            'items'        => $this->repo->untukTanggal((int) $g['id_kelas'], (int) $g['id_tahun_ajaran'], $tanggal), // Daftar siswa + statusnya
        ];
    }

    /**
     * Simpan batch dalam satu transaksi. Ditolak seluruhnya (422) bila tanggal hari Minggu atau hari libur kelas,
     * atau ada siswa yang bukan siswa aktif kelas ini. Satu siswa hanya satu catatan per tanggal (409 bila sudah ada;
     * untuk memperbaiki gunakan PUT). Sabtu adalah hari efektif.
     */
    public function simpan(array $g, array $in): array // Simpan absensi batch baru
    {
        $v = new Validasi($in); // Mulai validator input JSON
        [$tanggal, $items] = AbsensiValidator::batch($v, $in); // Validasi tanggal & daftar items (maks 100 siswa)
        $v->selesai(); // Jika ada error validasi -> lempar 422

        $this->periksaHariEfektif((int) $g['id_kelas'], (string) $tanggal); // Tolak 422 jika hari Minggu atau hari libur
        $ids = array_column($items, 'id_siswa'); // Kumpulkan semua id_siswa dari input
        $this->periksaSiswa($g, $ids); // Tolak 422 jika ada siswa yang bukan siswa aktif kelas Guru ini

        $sudah = $this->repo->sudahAda($ids, (string) $tanggal); // Cek apakah ada siswa yg sudah pernah diabsen di tanggal ini
        if ($sudah) { // Jika sudah ada -> tolak seluruh batch dengan 409 Conflict (koreksi wajib pakai PUT)
            throw HttpException::conflict(
                'Absensi tanggal ' . $tanggal . ' sudah tercatat untuk siswa: ' . implode(', ', $sudah) . '. Gunakan perbaikan (PUT) untuk mengubahnya.',
                ['id_siswa' => $sudah]
            );
        }

        Database::transaksi(function () use ($g, $tanggal, $items): void { // 1 transaksi All-or-Nothing (commit semua atau rollback semua)
            $this->repo->buatBanyak((int) $g['id_kelas'], (int) $g['id_tahun_ajaran'], (string) $g['semester'], (int) $g['id_guru'], (string) $tanggal, $items); // 1. Insert ke absensi_siswa
            $this->jurnal->tandaiSudah((int) $g['id_kelas'], (int) $g['id_tahun_ajaran'], (string) $tanggal); // 2. Tandai jurnal_absen_kelas = sudah
        });

        return ['tanggal' => $tanggal, 'jumlah' => count($items), 'status_kelas' => 'sudah']; // Kembalikan ringkasan
    }

    /** Perbaiki status kehadiran satu catatan milik kelas sendiri. */
    public function koreksi(array $g, int $id, array $in): array // Koreksi status 1 siswa lewat PUT
    {
        $a = $this->repo->cari($id, (int) $g['id_kelas'], (int) $g['id_tahun_ajaran']) // Cari absensi milik kelas & tahun ajaran Guru sendiri
            ?? throw HttpException::notFound('Data absensi tidak ditemukan.'); // Jika bukan milik kelasnya -> 404

        $v = new Validasi($in);
        $status = AbsensiValidator::status($v); // Validasi status (hadir/sakit/izin/alpa)
        $v->selesai(); // Lempar 422 jika invalid

        $this->periksaSiswa($g, [$a['id_siswa']]); // Pastikan siswa masih berstatus aktif di kelas ini
        $this->repo->ubahStatus($id, (string) $status); // Update status di DB

        $a['status'] = $status; // Perbarui nilai status untuk respons JSON
        return $a;
    }

    private function periksaHariEfektif(int $idKelas, string $tanggal): void // Cek Minggu & tabel hari_libur
    {
        if ((new \DateTimeImmutable($tanggal))->format('N') === '7') { // Format 'N': 1=Senin ... 6=Sabtu (efektif), 7=Minggu (libur)
            throw HttpException::unprocessable('Hari Minggu bukan hari efektif; absensi tidak dapat dicatat.', ['tanggal' => 'Hari Minggu.']);
        }
        $libur = $this->libur->liburUntukKelas($tanggal, $idKelas); // Cek hari libur umum maupun khusus kelas ini
        if ($libur !== null) { // Jika tanggal tercatat libur
            $ket = ($libur['keterangan'] ?? '') !== '' ? ' (' . $libur['keterangan'] . ')' : '';
            throw HttpException::unprocessable('Tanggal ini hari libur' . $ket . '; absensi tidak dapat dicatat.', ['tanggal' => 'Hari libur.']);
        }
    }

    /** Hanya siswa AKTIF di kelas Guru ini yang boleh diabsen (SRS-ABS-12). */
    private function periksaSiswa(array $g, array $ids): void // Pagar keamanan anti siswa kelas lain / siswa non-aktif
    {
        $boleh = array_column($this->riwayat->siswaAktifKelas((int) $g['id_kelas'], (int) $g['id_tahun_ajaran']), 'id_siswa'); // Daftar id siswa sah di kelas ini
        $tolak = array_values(array_diff($ids, $boleh)); // Cari id siswa dari input yang tidak ada di daftar sah
        if ($tolak) { // Jika ada 1 saja siswa tidak sah -> tolak seluruhnya (422)
            throw HttpException::unprocessable(
                'Sebagian siswa bukan siswa aktif di kelas Anda.',
                ['id_siswa' => 'Tidak valid: ' . implode(', ', $tolak)]
            );
        }
    }
}
