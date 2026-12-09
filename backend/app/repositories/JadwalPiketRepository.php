<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Helpers\SqlHelper;
use PDO;

/** Header piket per kelas/tahun/hari. Query selalu dibatasi kelas dan tahun ajaran milik Guru yang login. */
final class JadwalPiketRepository
{
    private const KOLOM_UBAH = ['hari', 'keterangan', 'id_guru_penetap']; // Whitelist kolom jadwal piket yang boleh diubah
    private const SELECT = 'SELECT p.id_piket, p.id_kelas, p.id_tahun_ajaran, p.hari, p.keterangan FROM jadwal_piket p'; // Query dasar tabel jadwal_piket
    private const URUT_HARI = "FIELD(p.hari, 'senin','selasa','rabu','kamis','jumat','sabtu')"; // Urutan khusus hari Senin -> Sabtu (bukan abjad)

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function daftar(int $idKelas, int $idTahun): array // Ambil seluruh jadwal piket kelas & tahun ajaran Guru
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE p.id_kelas = ? AND p.id_tahun_ajaran = ? ORDER BY ' . self::URUT_HARI); // Prepared statement (anti SQL Injection) | [LIVE EDIT ORDER BY] Urut hari Senin -> Sabtu
        $st->execute([$idKelas, $idTahun]);
        return array_map([$this, 'rapikan'], $st->fetchAll());
    }

    public function cari(int $id, int $idKelas, int $idTahun): ?array // Cari 1 header jadwal piket milik kelas & tahun ajaran Guru
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE p.id_piket = ? AND p.id_kelas = ? AND p.id_tahun_ajaran = ?'); // Prepared statement (anti SQL Injection)
        $st->execute([$id, $idKelas, $idTahun]);
        $r = $st->fetch();
        return $r === false ? null : $this->rapikan($r);
    }

    public function buat(int $idKelas, int $idTahun, string $hari, ?string $keterangan, int $idGuru): int // Insert header jadwal piket baru & kembalikan id_piket
    {
        $st = $this->db->prepare('INSERT INTO jadwal_piket (id_kelas, id_tahun_ajaran, hari, keterangan, id_guru_penetap) VALUES (?, ?, ?, ?, ?)'); // Prepared statement INSERT
        $st->execute([$idKelas, $idTahun, $hari, $keterangan, $idGuru]);
        return (int) $this->db->lastInsertId();
    }

    public function ubah(int $id, array $changes): void // Update jadwal piket lewat SqlHelper (whitelist + prepared statement)
    {
        SqlHelper::update($this->db, 'jadwal_piket', 'id_piket', $id, $changes, self::KOLOM_UBAH);
    }

    /** Baris piket_siswa ikut terhapus (ON DELETE CASCADE). */
    public function hapus(int $id): void // Hapus header jadwal piket berdasarkan id_piket
    {
        $st = $this->db->prepare('DELETE FROM jadwal_piket WHERE id_piket = ?'); // Prepared statement DELETE
        $st->execute([$id]);
    }

    public function adaHari(int $idKelas, int $idTahun, string $hari, ?int $kecuali): bool // Cek duplikat hari piket pada kelas & tahun yang sama (kecuali id sendiri saat edit)
    {
        $st = $this->db->prepare('SELECT 1 FROM jadwal_piket WHERE id_kelas = ? AND id_tahun_ajaran = ? AND hari = ? AND id_piket <> ? LIMIT 1'); // Prepared statement cek duplikat
        $st->execute([$idKelas, $idTahun, $hari, $kecuali ?? 0]);
        return $st->fetchColumn() !== false;
    }

    private function rapikan(array $r): array // Casting kolom ID menjadi integer untuk JSON
    {
        foreach (['id_piket', 'id_kelas', 'id_tahun_ajaran'] as $k) {
            $r[$k] = (int) $r[$k];
        }
        return $r;
    }
}
