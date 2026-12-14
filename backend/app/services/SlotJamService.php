<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Helpers\Validasi;
use App\Repositories\SlotJamRepository;
use App\Validators\JadwalValidator;

final class SlotJamService
{
    public const JENIS = ['pelajaran', 'istirahat'];

    private SlotJamRepository $repo;

    public function __construct(?SlotJamRepository $repo = null)
    {
        $this->repo = $repo ?? new SlotJamRepository();
    }

    public function daftar(bool $hanyaAktif = false): array
    {
        $items = $this->repo->daftar($hanyaAktif);
        return ['items' => $items, 'total' => count($items)];
    }

    public function detail(int $id): array
    {
        return $this->repo->cari($id) ?? throw HttpException::notFound('Slot jam pelajaran tidak ditemukan.');
    }

    public function buat(array $in): array
    {
        $d = $this->validasi($in, null);
        $id = $this->repo->buat($d);
        return $this->detail($id);
    }

    public function ubah(int $id, array $in): array
    {
        $lama = $this->detail($id);
        $d = $this->validasi($in, $id);

        if ($lama['jenis'] === 'pelajaran' && $d['jenis'] === 'istirahat' && $this->repo->dipakaiDiJadwal($id)) {
            throw HttpException::conflict('Slot ini sudah dipakai pada jadwal pelajaran dan tidak dapat diubah menjadi istirahat.');
        }

        Database::transaksi(function () use ($id, $d): void {
            $this->repo->ubah($id, $d);
            if ($d['jenis'] === 'pelajaran') {
                $this->repo->sinkronJamJadwal($id, $d['jam_mulai'], $d['jam_selesai']);
            }
        });

        return $this->detail($id);
    }

    public function hapus(int $id): void
    {
        $this->detail($id);
        if ($this->repo->dipakaiDiJadwal($id)) {
            throw HttpException::conflict('Slot jam ini masih dipakai di jadwal pelajaran. Nonaktifkan slot atau hapus jadwal terkait terlebih dahulu.');
        }
        $this->repo->hapus($id);
    }

    private function validasi(array $in, ?int $kecuali): array
    {
        $v = new Validasi($in);
        $urutan    = $v->bilangan('urutan', 'Urutan', true, 1, 30);
        $namaSlot  = $v->string('nama_slot', 'Nama slot', true, 30);
        $jenis     = $v->enum('jenis', 'Jenis slot', self::JENIS, true);
        $jamMulai  = JadwalValidator::jam($v, 'jam_mulai', 'Jam mulai');
        $jamSelesai = JadwalValidator::jam($v, 'jam_selesai', 'Jam selesai');
        $aktif     = $v->bool('aktif', 'Status aktif', true) ?? true;

        if ($jamMulai !== null && $jamSelesai !== null && $jamSelesai <= $jamMulai) {
            $v->error('jam_selesai', 'Jam selesai harus lebih besar dari jam mulai.');
        }
        $v->selesai();

        if ($this->repo->urutanTerpakai((int) $urutan, $kecuali)) {
            throw HttpException::conflict('Urutan ' . $urutan . ' sudah digunakan oleh slot jam lain.');
        }

        if ($aktif) {
            $bentrok = $this->repo->bentrokJam((string) $jamMulai, (string) $jamSelesai, $kecuali);
            if ($bentrok !== null) {
                throw HttpException::conflict(sprintf(
                    'Rentang waktu bertabrakan dengan slot "%s" (%s-%s).',
                    $bentrok['nama_slot'],
                    substr((string) $bentrok['jam_mulai'], 0, 5),
                    substr((string) $bentrok['jam_selesai'], 0, 5)
                ));
            }
        }

        return [
            'urutan'      => (int) $urutan,
            'nama_slot'   => (string) $namaSlot,
            'jenis'       => (string) $jenis,
            'jam_mulai'   => (string) $jamMulai,
            'jam_selesai' => (string) $jamSelesai,
            'aktif'       => $aktif,
        ];
    }
}
