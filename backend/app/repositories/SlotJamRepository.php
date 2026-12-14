<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/** Master slot jam pelajaran (JP 1..terakhir + istirahat) dikelola Admin. */
final class SlotJamRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function daftar(bool $hanyaAktif = false): array
    {
        $sql = 'SELECT id_slot, urutan, nama_slot, jenis, jam_mulai, jam_selesai, aktif
                FROM slot_jam_pelajaran' . ($hanyaAktif ? ' WHERE aktif = 1' : '') . ' ORDER BY urutan, jam_mulai, id_slot';
        return array_map([$this, 'rapikan'], $this->db->query($sql)->fetchAll());
    }

    public function cari(int $id): ?array
    {
        $st = $this->db->prepare(
            'SELECT id_slot, urutan, nama_slot, jenis, jam_mulai, jam_selesai, aktif
             FROM slot_jam_pelajaran WHERE id_slot = ?'
        );
        $st->execute([$id]);
        $r = $st->fetch();
        return $r === false ? null : $this->rapikan($r);
    }

    public function buat(array $d): int
    {
        $st = $this->db->prepare(
            'INSERT INTO slot_jam_pelajaran (urutan, nama_slot, jenis, jam_mulai, jam_selesai, aktif)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $d['urutan'], $d['nama_slot'], $d['jenis'], $d['jam_mulai'], $d['jam_selesai'], $d['aktif'] ? 1 : 0,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function ubah(int $id, array $d): void
    {
        $st = $this->db->prepare(
            'UPDATE slot_jam_pelajaran
             SET urutan = ?, nama_slot = ?, jenis = ?, jam_mulai = ?, jam_selesai = ?, aktif = ?
             WHERE id_slot = ?'
        );
        $st->execute([
            $d['urutan'], $d['nama_slot'], $d['jenis'], $d['jam_mulai'], $d['jam_selesai'], $d['aktif'] ? 1 : 0, $id,
        ]);
    }

    /** Sinkronkan jam_mulai & jam_selesai pada jadwal_pelajaran yang memakai slot ini. */
    public function sinkronJamJadwal(int $idSlot, string $jamMulai, string $jamSelesai): void
    {
        $st = $this->db->prepare(
            'UPDATE jadwal_pelajaran SET jam_mulai = ?, jam_selesai = ? WHERE id_slot = ?'
        );
        $st->execute([$jamMulai, $jamSelesai, $idSlot]);
    }

    public function hapus(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM slot_jam_pelajaran WHERE id_slot = ?');
        $st->execute([$id]);
    }

    public function urutanTerpakai(int $urutan, ?int $kecuali): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM slot_jam_pelajaran WHERE urutan = ? AND id_slot <> ? LIMIT 1');
        $st->execute([$urutan, $kecuali ?? 0]);
        return $st->fetchColumn() !== false;
    }

    public function bentrokJam(string $mulai, string $selesai, ?int $kecuali): ?array
    {
        $st = $this->db->prepare(
            'SELECT id_slot, nama_slot, jam_mulai, jam_selesai
             FROM slot_jam_pelajaran
             WHERE aktif = 1 AND jam_mulai < ? AND jam_selesai > ? AND id_slot <> ? LIMIT 1'
        );
        $st->execute([$selesai, $mulai, $kecuali ?? 0]);
        $r = $st->fetch();
        return $r === false ? null : $r;
    }

    public function dipakaiDiJadwal(int $idSlot): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM jadwal_pelajaran WHERE id_slot = ? LIMIT 1');
        $st->execute([$idSlot]);
        return $st->fetchColumn() !== false;
    }

    private function rapikan(array $r): array
    {
        return [
            'id_slot'     => (int) $r['id_slot'],
            'urutan'      => (int) $r['urutan'],
            'nama_slot'   => (string) $r['nama_slot'],
            'jenis'       => (string) $r['jenis'],
            'jam_mulai'   => substr((string) $r['jam_mulai'], 0, 5),
            'jam_selesai' => substr((string) $r['jam_selesai'], 0, 5),
            'aktif'       => ((int) $r['aktif']) === 1,
        ];
    }
}
