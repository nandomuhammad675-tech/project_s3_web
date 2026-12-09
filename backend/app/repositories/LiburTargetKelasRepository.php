<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/** Target kelas hari libur. Tanpa baris = berlaku untuk semua kelas. */
// Repository tabel pivot libur_target_kelas (relasi hari libur <-> kelas target).
final class LiburTargetKelasRepository
{
    private PDO $db;

    // Terima koneksi PDO (bisa ikut transaksi Service) atau pakai koneksi default.
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /** @return int[] */
    // Ambil daftar id_kelas target untuk 1 hari libur pakai Prepared Statement anti SQL Injection.
    public function untuk(int $idLibur): array
    {
        // [LIVE EDIT - ORDER BY] Urutan id_kelas diatur di ORDER BY id_kelas di bawah.
        $st = $this->db->prepare('SELECT id_kelas FROM libur_target_kelas WHERE id_libur = ? ORDER BY id_kelas');
        $st->execute([$idLibur]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @param int[] $idLibur @return array<int, int[]> id_libur => daftar id_kelas */
    // Batch query target kelas untuk banyak id_libur sekaligus (mencegah N+1 query).
    public function untukBanyak(array $idLibur): array
    {
        if (!$idLibur) {
            return [];
        }
        // Buat placeholder ?,?,... dinamis untuk IN (...) agar aman anti SQL Injection lewat Prepared Statement.
        $in = implode(',', array_fill(0, count($idLibur), '?'));
        // [LIVE EDIT - ORDER BY] Urutan id_kelas per hari libur diatur di ORDER BY id_kelas di bawah.
        $st = $this->db->prepare("SELECT id_libur, id_kelas FROM libur_target_kelas WHERE id_libur IN ($in) ORDER BY id_kelas");
        $st->execute(array_values($idLibur));
        $hasil = [];
        foreach ($st->fetchAll() as $r) {
            $hasil[(int) $r['id_libur']][] = (int) $r['id_kelas'];
        }
        return $hasil;
    }

    /** Ganti seluruh target. Kelas yang tidak ada ditolak database (1452 => 422). */
    // Ganti semua target kelas: hapus relasi lama lalu insert ID unik baru (dipanggil dalam transaksi); pakai Prepared Statement.
    public function ganti(int $idLibur, array $idKelas): void
    {
        $del = $this->db->prepare('DELETE FROM libur_target_kelas WHERE id_libur = ?');
        $del->execute([$idLibur]);

        $ins = $this->db->prepare('INSERT INTO libur_target_kelas (id_libur, id_kelas) VALUES (?, ?)');
        foreach (array_unique($idKelas) as $k) {
            $ins->execute([$idLibur, $k]);
        }
    }
}
