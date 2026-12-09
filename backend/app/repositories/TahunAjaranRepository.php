<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\TahunAjaran;
use PDO;

// Repository CRUD dan pengelolaan status aktif/semester pada tabel tahun_ajaran.
final class TahunAjaranRepository
{
    // Daftar kolom standar tabel tahun_ajaran untuk query SELECT.
    private const KOLOM = 'id_tahun_ajaran, nama_tahun, semester_aktif, status_aktif';

    private PDO $db;

    // Terima koneksi PDO (bisa ikut transaksi aktivasi di Service) atau pakai koneksi default.
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /** @return TahunAjaran[] terbaru lebih dulu */
    // Ambil semua tahun ajaran (query statis tanpa input user) lalu hidrasi ke model TahunAjaran.
    public function daftar(): array
    {
        // [LIVE EDIT - ORDER BY] Urutan daftar tahun ajaran diatur di ORDER BY nama_tahun DESC di bawah (terbaru dulu).
        $rows = $this->db->query('SELECT ' . self::KOLOM . ' FROM tahun_ajaran ORDER BY nama_tahun DESC')->fetchAll();
        return array_map([$this, 'hidrasi'], $rows);
    }

    // Cari 1 tahun ajaran berdasarkan id_tahun_ajaran memakai Prepared Statement anti SQL Injection.
    public function cari(int $id): ?TahunAjaran
    {
        $st = $this->db->prepare('SELECT ' . self::KOLOM . ' FROM tahun_ajaran WHERE id_tahun_ajaran = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r === false ? null : $this->hidrasi($r);
    }

    // Ambil 1 tahun ajaran yang sedang aktif (status_aktif = 1 LIMIT 1).
    public function aktif(): ?TahunAjaran
    {
        $r = $this->db->query('SELECT ' . self::KOLOM . ' FROM tahun_ajaran WHERE status_aktif = 1 LIMIT 1')->fetch();
        return $r === false ? null : $this->hidrasi($r);
    }

    /** Tahun ajaran baru selalu belum aktif dan dimulai dari semester ganjil. */
    // Tambah tahun ajaran baru (default semester='ganjil', status_aktif=0) pakai Prepared Statement anti SQL Injection.
    public function buat(string $nama): int
    {
        $st = $this->db->prepare("INSERT INTO tahun_ajaran (nama_tahun, semester_aktif, status_aktif) VALUES (?, 'ganjil', 0)");
        $st->execute([$nama]);
        return (int) $this->db->lastInsertId();
    }

    // Perbarui nama_tahun berdasarkan id_tahun_ajaran memakai Prepared Statement anti SQL Injection.
    public function ubahNama(int $id, string $nama): void
    {
        $st = $this->db->prepare('UPDATE tahun_ajaran SET nama_tahun = ? WHERE id_tahun_ajaran = ?');
        $st->execute([$nama, $id]);
    }

    // Ubah semester_aktif (ganjil/genap) berdasarkan id_tahun_ajaran memakai Prepared Statement anti SQL Injection.
    public function ubahSemester(int $id, string $semester): void
    {
        $st = $this->db->prepare('UPDATE tahun_ajaran SET semester_aktif = ? WHERE id_tahun_ajaran = ?');
        $st->execute([$semester, $id]);
    }

    // Hapus tahun ajaran berdasarkan id_tahun_ajaran memakai Prepared Statement anti SQL Injection.
    public function hapus(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM tahun_ajaran WHERE id_tahun_ajaran = ?');
        $st->execute([$id]);
    }

    /** Sudah ada log kenaikan kelas dengan tahun ini sebagai tujuan? */
    // Cek cepat (SELECT 1 ... LIMIT 1) apakah tahun ajaran ini tercatat di log_promosi_siswa; pakai Prepared Statement.
    public function adaLogPromosiKeTahun(int $id): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM log_promosi_siswa WHERE id_tahun_tujuan = ? LIMIT 1');
        $st->execute([$id]);
        return $st->fetchColumn() !== false;
    }

    // Nonaktifkan semua tahun ajaran aktif (dipanggil bersama aktifkan() dalam 1 transaksi agar hanya 1 yg aktif).
    public function nonaktifkanSemua(): void
    {
        $this->db->exec('UPDATE tahun_ajaran SET status_aktif = 0 WHERE status_aktif = 1');
    }

    // Aktifkan 1 tahun ajaran (status_aktif = 1) berdasarkan ID memakai Prepared Statement anti SQL Injection.
    public function aktifkan(int $id): void
    {
        $st = $this->db->prepare('UPDATE tahun_ajaran SET status_aktif = 1 WHERE id_tahun_ajaran = ?');
        $st->execute([$id]);
    }

    // Konversi baris array hasil PDO menjadi objek model TahunAjaran bertipe ketat.
    private function hidrasi(array $r): TahunAjaran
    {
        return new TahunAjaran((int) $r['id_tahun_ajaran'], (string) $r['nama_tahun'], (string) $r['semester_aktif'], (bool) $r['status_aktif']);
    }
}
