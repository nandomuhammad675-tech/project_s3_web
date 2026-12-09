<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Helpers\SqlHelper;
use App\Models\Kelas;
use PDO;

// Repository CRUD dan validasi aturan rombel/wali pada tabel kelas.
final class KelasRepository
{
    // Daftar putih (whitelist) kolom yang boleh diubah via SqlHelper::update.
    private const KOLOM_UBAH = ['tingkat_kelas', 'nama_kelas', 'id_guru_wali'];

    // Query dasar: JOIN tahun_ajaran (nama_tahun), LEFT JOIN data_guru (wali boleh NULL), + subquery hitung jumlah_siswa.
    private const SELECT = 'SELECT k.id_kelas, k.id_tahun_ajaran, t.nama_tahun, k.tingkat_kelas, k.nama_kelas, k.id_guru_wali,
                g.nama_guru AS nama_guru_wali,
                (SELECT COUNT(*) FROM riwayat_kelas r WHERE r.id_kelas = k.id_kelas) AS jumlah_siswa
            FROM kelas k
            JOIN tahun_ajaran t ON t.id_tahun_ajaran = k.id_tahun_ajaran
            LEFT JOIN data_guru g ON g.id_guru = k.id_guru_wali';

    private PDO $db;

    // Terima koneksi PDO (bisa ikut transaksi Service) atau pakai koneksi default.
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /** @return array<int, array> */
    // Ambil daftar kelas (filter opsional id_tahun_ajaran + paginasi LIMIT/OFFSET).
    public function daftar(?int $idTahun, int $limit, int $offset): array
    {
        $where = $idTahun !== null ? ' WHERE k.id_tahun_ajaran = ?' : '';
        // [LIVE EDIT - ORDER BY] Ubah urutan daftar kelas di sini (default: tahun terbaru, tingkat, lalu nama kelas).
        // Pakai PDO Prepared Statement + bindValue(PDO::PARAM_INT) untuk keamanan anti SQL Injection & tipe integer LIMIT/OFFSET.
        $st = $this->db->prepare(self::SELECT . $where . ' ORDER BY t.nama_tahun DESC, k.tingkat_kelas, k.nama_kelas LIMIT ? OFFSET ?');
        $i = 1;
        if ($idTahun !== null) {
            $st->bindValue($i++, $idTahun, PDO::PARAM_INT);
        }
        $st->bindValue($i++, $limit, PDO::PARAM_INT);
        $st->bindValue($i, $offset, PDO::PARAM_INT);
        $st->execute();
        return array_map(static fn(array $r): array => Kelas::dariBaris($r)->toArray(), $st->fetchAll());
    }

    // Hitung total kelas untuk paginasi (semua tahun atau difilter id_tahun_ajaran pakai Prepared Statement anti SQL Injection).
    public function total(?int $idTahun): int
    {
        if ($idTahun === null) {
            return (int) $this->db->query('SELECT COUNT(*) FROM kelas')->fetchColumn();
        }
        $st = $this->db->prepare('SELECT COUNT(*) FROM kelas WHERE id_tahun_ajaran = ?');
        $st->execute([$idTahun]);
        return (int) $st->fetchColumn();
    }

    // Cari 1 kelas berdasarkan id_kelas memakai Prepared Statement anti SQL Injection; kembalikan model Kelas atau null.
    public function cari(int $id): ?Kelas
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE k.id_kelas = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r === false ? null : Kelas::dariBaris($r);
    }

    // Tambah kelas baru pakai Prepared Statement (VALUES ?,?,?,?) anti SQL Injection; kembalikan ID baru.
    public function buat(int $idTahun, int $tingkat, string $nama, ?int $idGuruWali): int
    {
        $st = $this->db->prepare('INSERT INTO kelas (id_tahun_ajaran, tingkat_kelas, nama_kelas, id_guru_wali) VALUES (?, ?, ?, ?)');
        $st->execute([$idTahun, $tingkat, $nama, $idGuruWali]);
        return (int) $this->db->lastInsertId();
    }

    // Update kolom terpilih lewat SqlHelper::update (tervalidasi whitelist KOLOM_UBAH + Prepared Statement).
    public function ubah(int $id, array $changes): void
    {
        SqlHelper::update($this->db, 'kelas', 'id_kelas', $id, $changes, self::KOLOM_UBAH);
    }

    // Hapus kelas berdasarkan id_kelas memakai Prepared Statement anti SQL Injection.
    public function hapus(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM kelas WHERE id_kelas = ?');
        $st->execute([$id]);
    }

    /** Jumlah kelas pada tahun ajaran dan tingkat tertentu (aturan rombel), tanpa menghitung kelas $kecuali. */
    // Cek batas jumlah rombel per tingkat & tahun ajaran (kecualikan id_kelas saat edit) pakai Prepared Statement.
    public function hitungRombel(int $idTahun, int $tingkat, ?int $kecuali): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM kelas WHERE id_tahun_ajaran = ? AND tingkat_kelas = ? AND id_kelas <> ?');
        $st->execute([$idTahun, $tingkat, $kecuali ?? 0]);
        return (int) $st->fetchColumn();
    }

    /** Guru sudah menjadi wali kelas lain pada tahun ajaran ini? */
    // Validasi 1 guru tidak merangkap 2 wali kelas di tahun ajaran sama (SELECT 1 ... LIMIT 1) pakai Prepared Statement.
    public function waliSudahDipakai(int $idTahun, int $idGuru, ?int $kecuali): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM kelas WHERE id_tahun_ajaran = ? AND id_guru_wali = ? AND id_kelas <> ? LIMIT 1');
        $st->execute([$idTahun, $idGuru, $kecuali ?? 0]);
        return $st->fetchColumn() !== false;
    }

    /** Kelas masih menjadi target hari libur? (database tidak menolak karena FK-nya CASCADE) */
    // Cegah hapus kelas jika masih dipakai di libur_target_kelas; pakai Prepared Statement anti SQL Injection.
    public function adaTargetLibur(int $id): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM libur_target_kelas WHERE id_kelas = ? LIMIT 1');
        $st->execute([$id]);
        return $st->fetchColumn() !== false;
    }
}
