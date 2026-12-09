<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Helpers\Pagination;
use App\Helpers\SqlHelper;
use App\Models\Siswa;
use PDO;

final class DataSiswaRepository
{
    private const KOLOM_UBAH = ['nama_siswa', 'nisn_resmi', 'nama_wali', 'no_hp_wali', 'status_siswa']; // Whitelist kolom data siswa yang boleh diubah

    /**
     * Syarat akses Wali (FR-AUTH-08/14): siswa berstatus aktif DAN punya riwayat_kelas
     * pada tahun ajaran yang sedang aktif.
     */
    // Fragmen WHERE: siswa harus aktif + EXISTS di riwayat_kelas JOIN tahun_ajaran aktif
    private const SYARAT_WALI = "s.status_siswa = 'aktif'
        AND EXISTS (SELECT 1 FROM riwayat_kelas r
                    JOIN tahun_ajaran t ON t.id_tahun_ajaran = r.id_tahun_ajaran
                    WHERE r.id_siswa = s.id_siswa AND t.status_aktif = 1)";

    /** Siswa + kelas pada tahun ajaran aktif (bila ada). Urutan kolom dipertahankan: id dulu. */
    // Query dasar Admin: data_siswa LEFT JOIN riwayat_kelas (tahun aktif) LEFT JOIN kelas
    private const SELECT_ADMIN = "SELECT s.id_siswa, s.nama_siswa, s.nisn_resmi, s.status_siswa, s.nama_wali, s.no_hp_wali,
                k.id_kelas AS id_kelas_aktif, k.nama_kelas AS kelas_aktif
            FROM data_siswa s
            LEFT JOIN riwayat_kelas r ON r.id_siswa = s.id_siswa
                 AND r.id_tahun_ajaran = (SELECT id_tahun_ajaran FROM tahun_ajaran WHERE status_aktif = 1 LIMIT 1)
            LEFT JOIN kelas k ON k.id_kelas = r.id_kelas";

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    // ------------------------------------------------------------ Wali

    public function cariWaliAktifByNisn(string $nisn): ?Siswa // Cari siswa aktif + terdaftar tahun aktif berdasarkan NISN (login Wali)
    {
        $st = $this->db->prepare( // Prepared statement (anti SQL Injection)
            'SELECT s.id_siswa, s.nama_siswa, s.nisn_resmi, s.status_siswa FROM data_siswa s
             WHERE s.nisn_resmi = ? AND ' . self::SYARAT_WALI . ' LIMIT 1'
        );
        $st->execute([$nisn]);
        return $this->hidrasi($st->fetch());
    }

    public function cariWaliAktifById(int $id): ?Siswa // Validasi sesi Wali: pastikan siswa masih aktif di tahun ajaran aktif
    {
        $st = $this->db->prepare( // Prepared statement (anti SQL Injection)
            'SELECT s.id_siswa, s.nama_siswa, s.nisn_resmi, s.status_siswa FROM data_siswa s
             WHERE s.id_siswa = ? AND ' . self::SYARAT_WALI . ' LIMIT 1'
        );
        $st->execute([$id]);
        return $this->hidrasi($st->fetch());
    }

    /** Profil siswa untuk Wali: hanya field yang boleh tampil (tanpa kontak wali). */
    public function profilWali(int $idSiswa): ?array // Ambil profil lengkap siswa untuk Wali (JOIN riwayat_kelas, tahun_ajaran aktif, kelas, LEFT JOIN data_guru)
    {
        $st = $this->db->prepare( // Prepared statement (anti SQL Injection)
            'SELECT s.nama_siswa, s.nisn_resmi AS nisn,
                    k.nama_kelas, k.tingkat_kelas, r.nomor_absen,
                    t.nama_tahun AS tahun_ajaran, t.semester_aktif AS semester,
                    g.nama_guru AS nama_wali_kelas
             FROM data_siswa s
             JOIN riwayat_kelas r ON r.id_siswa = s.id_siswa
             JOIN tahun_ajaran t  ON t.id_tahun_ajaran = r.id_tahun_ajaran AND t.status_aktif = 1
             JOIN kelas k         ON k.id_kelas = r.id_kelas
             LEFT JOIN data_guru g ON g.id_guru = k.id_guru_wali
             WHERE s.id_siswa = ? AND s.status_siswa = \'aktif\' LIMIT 1'
        );
        $st->execute([$idSiswa]);
        $r = $st->fetch();
        return $r === false ? null : $r;
    }

    // ------------------------------------------------------------ Admin

    /** Siswa apa pun statusnya, sebagai model (untuk aturan penempatan). */
    public function cariById(int $id): ?Siswa // Ambil 1 siswa (semua status) berdasarkan id_siswa
    {
        $st = $this->db->prepare('SELECT id_siswa, nama_siswa, nisn_resmi, status_siswa FROM data_siswa WHERE id_siswa = ?'); // Prepared statement (anti SQL Injection)
        $st->execute([$id]);
        return $this->hidrasi($st->fetch());
    }

    /** @return array<int, array> */
    public function daftarAdmin(?string $q, ?string $status, int $limit, int $offset): array // Ambil daftar siswa untuk Admin (filter cari nama/NISN & status + paginasi)
    {
        [$where, $params] = $this->filterAdmin($q, $status);
        $st = $this->db->prepare(self::SELECT_ADMIN . $where . ' ORDER BY s.nama_siswa, s.id_siswa LIMIT ? OFFSET ?'); // Prepared statement (anti SQL Injection) | [LIVE EDIT ORDER BY] Urut nama siswa A-Z
        $i = 1;
        foreach ($params as $p) {
            $st->bindValue($i++, $p); // Bind parameter filter
        }
        $st->bindValue($i++, $limit, PDO::PARAM_INT); // Bind LIMIT sebagai integer
        $st->bindValue($i, $offset, PDO::PARAM_INT); // Bind OFFSET sebagai integer
        $st->execute();
        return array_map([$this, 'rapikan'], $st->fetchAll());
    }

    public function totalAdmin(?string $q, ?string $status): int // Hitung total siswa sesuai filter Admin
    {
        [$where, $params] = $this->filterAdmin($q, $status);
        $st = $this->db->prepare('SELECT COUNT(*) FROM data_siswa s' . $where); // Prepared statement COUNT(*) anti SQL Injection
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    public function detailAdmin(int $id): ?array // Ambil detail 1 siswa + seluruh histori riwayat_kelas untuk Admin
    {
        $st = $this->db->prepare(self::SELECT_ADMIN . ' WHERE s.id_siswa = ?'); // Prepared statement ambil biodata + kelas aktif
        $st->execute([$id]);
        $r = $st->fetch();
        if ($r === false) {
            return null;
        }
        $siswa = $this->rapikan($r);

        // Query histori kelas: JOIN riwayat_kelas + tahun_ajaran + kelas (Prepared statement)
        $h = $this->db->prepare(
            'SELECT r.id_riwayat, r.id_tahun_ajaran, t.nama_tahun, r.id_kelas, k.nama_kelas, k.tingkat_kelas, r.nomor_absen
             FROM riwayat_kelas r
             JOIN tahun_ajaran t ON t.id_tahun_ajaran = r.id_tahun_ajaran
             JOIN kelas k ON k.id_kelas = r.id_kelas
             WHERE r.id_siswa = ? ORDER BY t.nama_tahun DESC' // [LIVE EDIT ORDER BY] Histori kelas: tahun ajaran terbaru di atas
        );
        $h->execute([$id]);
        $siswa['riwayat_kelas'] = $h->fetchAll();
        return $siswa;
    }

    /** Siswa baru selalu berstatus baru (default kolom). */
    public function buat(string $nama, string $nisn, ?string $namaWali, ?string $noHpWali): int // Insert siswa baru & kembalikan id_siswa
    {
        $st = $this->db->prepare('INSERT INTO data_siswa (nama_siswa, nisn_resmi, nama_wali, no_hp_wali) VALUES (?, ?, ?, ?)'); // Prepared statement INSERT (anti SQL Injection)
        $st->execute([$nama, $nisn, $namaWali, $noHpWali]);
        return (int) $this->db->lastInsertId();
    }

    public function ubah(int $id, array $changes): void // Update data siswa lewat SqlHelper (whitelist + prepared statement)
    {
        SqlHelper::update($this->db, 'data_siswa', 'id_siswa', $id, $changes, self::KOLOM_UBAH);
    }

    /** Ditolak database (1451 => 409) bila siswa sudah punya riwayat kelas atau data akademik. */
    public function hapus(int $id): void // Hapus siswa by id_siswa (gagal otomatis jika masih ada relasi FK)
    {
        $st = $this->db->prepare('DELETE FROM data_siswa WHERE id_siswa = ?'); // Prepared statement DELETE
        $st->execute([$id]);
    }

    private function filterAdmin(?string $q, ?string $status): array // Susun WHERE dinamis (cari LIKE nama/NISN + status_siswa) dengan placeholder ?
    {
        $w = [];
        $p = [];
        if ($q !== null && $q !== '') {
            $like = Pagination::like($q);
            $w[] = '(s.nama_siswa LIKE ? OR s.nisn_resmi LIKE ?)';
            $p[] = $like;
            $p[] = $like;
        }
        if ($status !== null) {
            $w[] = 's.status_siswa = ?';
            $p[] = $status;
        }
        return [$w ? ' WHERE ' . implode(' AND ', $w) : '', $p];
    }

    private function rapikan(array $r): array // Casting kolom ID ke int (atau null bila belum punya kelas aktif)
    {
        $r['id_siswa']        = (int) $r['id_siswa'];
        $r['id_kelas_aktif']  = $r['id_kelas_aktif'] === null ? null : (int) $r['id_kelas_aktif'];
        return $r;
    }

    private function hidrasi(array|false $r): ?Siswa // Konversi baris array DB menjadi objek model Siswa
    {
        return $r === false ? null : new Siswa(
            (int) $r['id_siswa'], (string) $r['nama_siswa'], (string) $r['nisn_resmi'], (string) $r['status_siswa']
        );
    }
}
