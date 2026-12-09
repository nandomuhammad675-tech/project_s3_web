<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Helpers\SqlHelper;
use PDO;

/** Mading / karya siswa. */
final class GaleriMadingRepository
{
    private const SELECT = 'SELECT id_mading, judul_karya, kategori, deskripsi, nama_penulis, file_gambar, status_tampil FROM galeri_mading'; // Query dasar tabel galeri_mading (Admin)

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function daftar(int $limit, int $offset): array // Ambil daftar semua karya mading Admin berpaginasi
    {
        $st = $this->db->prepare(self::SELECT . ' ORDER BY id_mading DESC LIMIT ? OFFSET ?'); // Prepared statement (anti SQL Injection) | [LIVE EDIT ORDER BY] Karya terbaru di atas
        $st->bindValue(1, $limit, PDO::PARAM_INT); // Bind LIMIT sebagai integer
        $st->bindValue(2, $offset, PDO::PARAM_INT); // Bind OFFSET sebagai integer
        $st->execute();
        return array_map([$this, 'rapikan'], $st->fetchAll());
    }

    public function total(): int // Hitung total seluruh karya mading untuk paginasi Admin
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM galeri_mading')->fetchColumn();
    }

    public function daftarPublik(int $limit, int $offset, ?string $kategori = null): array // Ambil karya mading publik (status_tampil = 1, opsional filter kategori)
    {
        $st = $this->db->prepare( // Prepared statement (anti SQL Injection)
            'SELECT id_mading, judul_karya, kategori, deskripsi, nama_penulis, file_gambar FROM galeri_mading
             WHERE status_tampil = 1' . ($kategori === null ? '' : ' AND kategori = ?') . ' ORDER BY id_mading DESC LIMIT ? OFFSET ?' // [LIVE EDIT ORDER BY] Karya publik terbaru di atas
        );
        $i = 1;
        if ($kategori !== null) { $st->bindValue($i++, $kategori); } // Bind filter kategori bila dikirim
        $st->bindValue($i++, $limit, PDO::PARAM_INT); // Bind LIMIT sebagai integer
        $st->bindValue($i, $offset, PDO::PARAM_INT); // Bind OFFSET sebagai integer
        $st->execute();
        return array_map(static function (array $r): array { // Casting id_mading ke int
            $r['id_mading'] = (int) $r['id_mading'];
            return $r;
        }, $st->fetchAll());
    }

    public function totalPublik(?string $kategori = null): int // Hitung total karya mading publik sesuai filter kategori
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM galeri_mading WHERE status_tampil = 1' . ($kategori === null ? '' : ' AND kategori = ?')); // Prepared statement COUNT(*) anti SQL Injection
        $st->execute($kategori === null ? [] : [$kategori]);
        return (int) $st->fetchColumn();
    }

    /** Kategori yang dipakai karya tampil (untuk saringan di website), urut abjad. */
    public function kategoriPublik(): array // Ambil daftar kategori unik (DISTINCT) dari karya yang tampil untuk filter website
    {
        return $this->db->query(
            "SELECT DISTINCT kategori FROM galeri_mading WHERE status_tampil = 1 AND kategori IS NOT NULL AND kategori <> '' ORDER BY kategori" // [LIVE EDIT ORDER BY] Urut kategori A-Z
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public function cari(int $id): ?array // Cari 1 karya mading berdasarkan id_mading
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE id_mading = ?'); // Prepared statement (anti SQL Injection)
        $st->execute([$id]);
        $r = $st->fetch();
        return $r === false ? null : $this->rapikan($r);
    }

    public function buat(array $d): int // Insert karya mading baru & kembalikan id_mading
    {
        $st = $this->db->prepare( // Prepared statement INSERT (anti SQL Injection)
            'INSERT INTO galeri_mading (judul_karya, kategori, deskripsi, nama_penulis, file_gambar, status_tampil) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $d['judul_karya'], $d['kategori'] ?? null, $d['deskripsi'] ?? null, $d['nama_penulis'] ?? null,
            $d['file_gambar'], (int) ($d['status_tampil'] ?? 1),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function ubah(int $id, array $changes): void // Update karya mading via SqlHelper (whitelist + prepared statement)
    {
        if (array_key_exists('status_tampil', $changes)) { // Konversi bool -> 0/1 untuk kolom TINYINT MySQL
            $changes['status_tampil'] = (int) $changes['status_tampil'];
        }
        SqlHelper::update($this->db, 'galeri_mading', 'id_mading', $id, $changes,
            ['judul_karya', 'kategori', 'deskripsi', 'nama_penulis', 'file_gambar', 'status_tampil']);
    }

    public function hapus(int $id): void // Hapus 1 karya mading berdasarkan id_mading
    {
        $st = $this->db->prepare('DELETE FROM galeri_mading WHERE id_mading = ?'); // Prepared statement DELETE
        $st->execute([$id]);
    }

    private function rapikan(array $r): array // Casting id_mading (int) dan status_tampil (bool) untuk JSON
    {
        $r['id_mading']     = (int) $r['id_mading'];
        $r['status_tampil'] = (bool) $r['status_tampil'];
        return $r;
    }
}
