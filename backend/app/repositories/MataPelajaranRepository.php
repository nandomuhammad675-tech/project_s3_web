<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/** Tabel sederhana: cukup array, tanpa model. */
// Repository CRUD tabel master mata_pelajaran.
final class MataPelajaranRepository
{
    private PDO $db;

    // Terima koneksi PDO atau pakai koneksi default Database::connection().
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    // Ambil daftar mata pelajaran dengan paginasi LIMIT/OFFSET memakai Prepared Statement + PDO::PARAM_INT anti SQL Injection.
    public function daftar(int $limit, int $offset): array
    {
        // [LIVE EDIT - ORDER BY] Urutan daftar mapel diatur di ORDER BY nama_mapel di bawah (A-Z).
        $st = $this->db->prepare('SELECT id_mapel, kode_mapel, nama_mapel FROM mata_pelajaran ORDER BY nama_mapel LIMIT ? OFFSET ?');
        $st->bindValue(1, $limit, PDO::PARAM_INT);
        $st->bindValue(2, $offset, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    // Hitung total seluruh mata pelajaran untuk paginasi (query statis tanpa input user).
    public function total(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM mata_pelajaran')->fetchColumn();
    }

    // Cari 1 mata pelajaran berdasarkan id_mapel memakai Prepared Statement anti SQL Injection.
    public function cari(int $id): ?array
    {
        $st = $this->db->prepare('SELECT id_mapel, kode_mapel, nama_mapel FROM mata_pelajaran WHERE id_mapel = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r === false ? null : $r;
    }

    // Tambah mata pelajaran baru (kode_mapel opsional) memakai Prepared Statement anti SQL Injection; kembalikan ID baru.
    public function buat(?string $kode, string $nama): int
    {
        $st = $this->db->prepare('INSERT INTO mata_pelajaran (kode_mapel, nama_mapel) VALUES (?, ?)');
        $st->execute([$kode, $nama]);
        return (int) $this->db->lastInsertId();
    }

    // Ubah kode_mapel & nama_mapel berdasarkan id_mapel memakai Prepared Statement anti SQL Injection.
    public function ubah(int $id, ?string $kode, string $nama): void
    {
        $st = $this->db->prepare('UPDATE mata_pelajaran SET kode_mapel = ?, nama_mapel = ? WHERE id_mapel = ?');
        $st->execute([$kode, $nama, $id]);
    }

    // Hapus mata pelajaran berdasarkan id_mapel memakai Prepared Statement anti SQL Injection.
    public function hapus(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM mata_pelajaran WHERE id_mapel = ?');
        $st->execute([$id]);
    }
}
