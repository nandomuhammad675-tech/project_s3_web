<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Helpers\SqlHelper;
use PDO;

final class EventSekolahRepository
{
    private const SELECT = 'SELECT id_event, nama_event, kategori, tanggal, deskripsi, banner, status_tampil FROM event_sekolah'; // Query dasar tabel event_sekolah (Admin)
    private const URUT   = ' ORDER BY (tanggal IS NULL), tanggal DESC, id_event DESC'; // [LIVE EDIT ORDER BY] Tanggal terbaru di atas (yang tanggal NULL di bawah)

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /** Admin: semua event, termasuk yang disembunyikan. $kategori opsional. */
    public function daftar(?string $kategori, int $limit, int $offset): array // Ambil daftar semua event Admin (opsional filter kategori)
    {
        [$where, $params] = $this->filter($kategori, false);
        return $this->ambil($where, $params, $limit, $offset);
    }

    public function total(?string $kategori): int // Hitung total event Admin sesuai filter kategori
    {
        [$where, $params] = $this->filter($kategori, false);
        return $this->hitung($where, $params);
    }

    /** Publik: hanya status_tampil = 1 (whitelist field). */
    public function daftarPublik(?string $kategori, int $limit, int $offset): array // Ambil daftar event publik (status_tampil = 1, pakai urutan self::URUT)
    {
        [$where, $params] = $this->filter($kategori, true);
        $st = $this->db->prepare( // Prepared statement (anti SQL Injection) | Urutan mengikuti konstanta self::URUT
            'SELECT id_event, nama_event, kategori, tanggal, deskripsi, banner FROM event_sekolah' . $where . self::URUT . ' LIMIT ? OFFSET ?'
        );
        $i = 1;
        foreach ($params as $p) {
            $st->bindValue($i++, $p); // Bind parameter kategori bila ada
        }
        $st->bindValue($i++, $limit, PDO::PARAM_INT); // Bind LIMIT sebagai integer
        $st->bindValue($i, $offset, PDO::PARAM_INT); // Bind OFFSET sebagai integer
        $st->execute();
        return array_map(static function (array $r): array { // Casting id_event ke int
            $r['id_event'] = (int) $r['id_event'];
            return $r;
        }, $st->fetchAll());
    }

    public function totalPublik(?string $kategori): int // Hitung total event publik (status_tampil = 1)
    {
        [$where, $params] = $this->filter($kategori, true);
        return $this->hitung($where, $params);
    }

    public function cari(int $id): ?array // Cari 1 event berdasarkan id_event
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE id_event = ?'); // Prepared statement (anti SQL Injection)
        $st->execute([$id]);
        $r = $st->fetch();
        return $r === false ? null : $this->rapikan($r);
    }

    public function buat(array $d): int // Insert event sekolah baru & kembalikan id_event
    {
        $st = $this->db->prepare( // Prepared statement INSERT (anti SQL Injection)
            'INSERT INTO event_sekolah (nama_event, kategori, tanggal, deskripsi, banner, status_tampil) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $d['nama_event'], $d['kategori'], $d['tanggal'] ?? null, $d['deskripsi'] ?? null,
            $d['banner'] ?? null, (int) ($d['status_tampil'] ?? 1),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function ubah(int $id, array $changes): void // Update kolom event lewat SqlHelper (whitelist + prepared statement)
    {
        if (array_key_exists('status_tampil', $changes)) { // Konversi bool -> 0/1 untuk kolom TINYINT MySQL
            $changes['status_tampil'] = (int) $changes['status_tampil'];
        }
        SqlHelper::update($this->db, 'event_sekolah', 'id_event', $id, $changes,
            ['nama_event', 'kategori', 'tanggal', 'deskripsi', 'banner', 'status_tampil']);
    }

    /** Galeri milik event ikut terhapus (CASCADE; data turunan milik event). */
    public function hapus(int $id): void // Hapus event berdasarkan id_event
    {
        $st = $this->db->prepare('DELETE FROM event_sekolah WHERE id_event = ?'); // Prepared statement DELETE
        $st->execute([$id]);
    }

    private function ambil(string $where, array $params, int $limit, int $offset): array // Helper eksekusi daftar event Admin berpaginasi (Prepared statement)
    {
        $st = $this->db->prepare(self::SELECT . $where . self::URUT . ' LIMIT ? OFFSET ?'); // Urutan mengikuti konstanta self::URUT
        $i = 1;
        foreach ($params as $p) {
            $st->bindValue($i++, $p);
        }
        $st->bindValue($i++, $limit, PDO::PARAM_INT);
        $st->bindValue($i, $offset, PDO::PARAM_INT);
        $st->execute();
        return array_map([$this, 'rapikan'], $st->fetchAll());
    }

    private function hitung(string $where, array $params): int // Helper eksekusi COUNT(*) sesuai filter (Prepared statement)
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM event_sekolah' . $where);
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    private function filter(?string $kategori, bool $hanyaTampil): array // Susun WHERE dinamis untuk filter status_tampil & kategori (placeholder ?)
    {
        $w = [];
        $p = [];
        if ($hanyaTampil) {
            $w[] = 'status_tampil = 1';
        }
        if ($kategori !== null) {
            $w[] = 'kategori = ?';
            $p[] = $kategori;
        }
        return [$w ? ' WHERE ' . implode(' AND ', $w) : '', $p];
    }

    private function rapikan(array $r): array // Casting id_event (int) dan status_tampil (bool) untuk JSON
    {
        $r['id_event']      = (int) $r['id_event'];
        $r['status_tampil'] = (bool) $r['status_tampil'];
        return $r;
    }
}
