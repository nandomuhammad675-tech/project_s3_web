<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class HariLiburRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function daftar(?string $dari, ?string $sampai, int $limit, int $offset): array // Ambil daftar hari libur (filter opsional rentang tanggal + paginasi)
    {
        [$where, $params] = $this->filter($dari, $sampai);
        $st = $this->db->prepare( // Prepared statement (anti SQL Injection)
            'SELECT id_libur, tanggal_libur, keterangan FROM hari_libur' . $where . ' ORDER BY tanggal_libur, id_libur LIMIT ? OFFSET ?' // [LIVE EDIT ORDER BY] Urut tanggal terawal -> terbaru
        );
        $i = 1;
        foreach ($params as $p) {
            $st->bindValue($i++, $p); // Bind parameter tanggal dari/sampai
        }
        $st->bindValue($i++, $limit, PDO::PARAM_INT); // Bind LIMIT sebagai integer
        $st->bindValue($i, $offset, PDO::PARAM_INT); // Bind OFFSET sebagai integer
        $st->execute();
        return $st->fetchAll();
    }

    public function total(?string $dari, ?string $sampai): int // Hitung total hari libur sesuai filter tanggal
    {
        [$where, $params] = $this->filter($dari, $sampai);
        $st = $this->db->prepare('SELECT COUNT(*) FROM hari_libur' . $where); // Prepared statement COUNT(*) anti SQL Injection
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    public function cari(int $id): ?array // Cari 1 hari libur berdasarkan id_libur
    {
        $st = $this->db->prepare('SELECT id_libur, tanggal_libur, keterangan FROM hari_libur WHERE id_libur = ?'); // Prepared statement (anti SQL Injection)
        $st->execute([$id]);
        $r = $st->fetch();
        return $r === false ? null : $r;
    }

    public function buat(string $tanggal, ?string $keterangan): int // Insert hari libur baru & kembalikan id_libur
    {
        $st = $this->db->prepare('INSERT INTO hari_libur (tanggal_libur, keterangan) VALUES (?, ?)'); // Prepared statement INSERT
        $st->execute([$tanggal, $keterangan]);
        return (int) $this->db->lastInsertId();
    }

    public function ubah(int $id, string $tanggal, ?string $keterangan): void // Update tanggal & keterangan hari libur
    {
        $st = $this->db->prepare('UPDATE hari_libur SET tanggal_libur = ?, keterangan = ? WHERE id_libur = ?'); // Prepared statement UPDATE
        $st->execute([$tanggal, $keterangan, $id]);
    }

    /** Baris libur_target_kelas ikut terhapus (ON DELETE CASCADE). */
    public function hapus(int $id): void // Hapus hari libur berdasarkan id_libur
    {
        $st = $this->db->prepare('DELETE FROM hari_libur WHERE id_libur = ?'); // Prepared statement DELETE
        $st->execute([$id]);
    }

    /**
     * Apakah $tanggal hari libur untuk kelas ini? Libur tanpa baris target berlaku untuk SEMUA kelas;
     * libur dengan target hanya berlaku untuk kelas yang tercantum (FR-LIBUR-02).
     * Hari Minggu TIDAK dicatat di sini (non-efektif otomatis, dicek terpisah di service).
     * @return array{id_libur:int, keterangan:?string}|null
     */
    public function liburUntukKelas(string $tanggal, int $idKelas): ?array // Cek apakah $tanggal termasuk libur umum (NOT EXISTS target) atau khusus kelas ini (EXISTS di libur_target_kelas)
    {
        $st = $this->db->prepare( // Prepared statement subquery EXISTS/NOT EXISTS (anti SQL Injection)
            'SELECT h.id_libur, h.keterangan FROM hari_libur h
             WHERE h.tanggal_libur = ?
               AND (NOT EXISTS (SELECT 1 FROM libur_target_kelas t WHERE t.id_libur = h.id_libur)
                    OR EXISTS (SELECT 1 FROM libur_target_kelas t WHERE t.id_libur = h.id_libur AND t.id_kelas = ?))
             LIMIT 1'
        );
        $st->execute([$tanggal, $idKelas]);
        $r = $st->fetch();
        return $r === false ? null : ['id_libur' => (int) $r['id_libur'], 'keterangan' => $r['keterangan']];
    }

    private function filter(?string $dari, ?string $sampai): array // Susun WHERE opsional rentang tanggal_libur >= ? dan <= ? (placeholder ?)
    {
        $w = [];
        $p = [];
        if ($dari !== null) {
            $w[] = 'tanggal_libur >= ?';
            $p[] = $dari;
        }
        if ($sampai !== null) {
            $w[] = 'tanggal_libur <= ?';
            $p[] = $sampai;
        }
        return [$w ? ' WHERE ' . implode(' AND ', $w) : '', $p];
    }
}
