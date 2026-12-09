<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Helpers\SqlHelper;
use PDO;

/**
 * Catatan kedisiplinan. TIDAK ada method hapus: catatan tidak dapat dihapus oleh siapa pun (FR-DIS-05, BR-29).
 * Semua query dibatasi kelas dan tahun ajaran milik Guru yang login.
 */
final class CatatanKedisiplinanRepository
{
    private const KOLOM_UBAH = ['tanggal', 'jenis_pelanggaran', 'catatan']; // Whitelist kolom yang boleh di-UPDATE (anti mass-assignment)

    // Query dasar: JOIN catatan_kedisiplinan dengan data_siswa agar nama_siswa ikut tampil
    private const SELECT = 'SELECT c.id_catatan, c.id_siswa, s.nama_siswa, c.tanggal, c.jenis_pelanggaran, c.catatan
            FROM catatan_kedisiplinan c JOIN data_siswa s ON s.id_siswa = c.id_siswa';

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function daftar(int $idKelas, int $idTahun, ?int $idSiswa, int $limit, int $offset): array // Ambil daftar catatan kedisiplinan kelas Guru (filter opsional per siswa)
    {
        $where  = ' WHERE c.id_kelas = ? AND c.id_tahun_ajaran = ?' . ($idSiswa !== null ? ' AND c.id_siswa = ?' : ''); // Wajib filter kelas & tahun ajaran milik Guru
        $params = $idSiswa !== null ? [$idKelas, $idTahun, $idSiswa] : [$idKelas, $idTahun];
        $st = $this->db->prepare(self::SELECT . $where . ' ORDER BY c.tanggal DESC, c.id_catatan DESC LIMIT ? OFFSET ?'); // Prepared statement (anti SQL Injection) | [LIVE EDIT ORDER BY] Terbaru di atas
        $i = 1;
        foreach ($params as $p) {
            $st->bindValue($i++, $p, PDO::PARAM_INT); // Bind parameter filter sebagai integer
        }
        $st->bindValue($i++, $limit, PDO::PARAM_INT); // Bind LIMIT sebagai integer
        $st->bindValue($i, $offset, PDO::PARAM_INT); // Bind OFFSET sebagai integer
        $st->execute();
        return array_map([$this, 'rapikan'], $st->fetchAll());
    }

    public function total(int $idKelas, int $idTahun, ?int $idSiswa): int // Hitung total catatan sesuai filter (untuk paginasi)
    {
        $sql = 'SELECT COUNT(*) FROM catatan_kedisiplinan c WHERE c.id_kelas = ? AND c.id_tahun_ajaran = ?' . ($idSiswa !== null ? ' AND c.id_siswa = ?' : '');
        $st = $this->db->prepare($sql); // Prepared statement COUNT(*) anti SQL Injection
        $st->execute($idSiswa !== null ? [$idKelas, $idTahun, $idSiswa] : [$idKelas, $idTahun]);
        return (int) $st->fetchColumn();
    }

    public function cari(int $id, int $idKelas, int $idTahun): ?array // Cari 1 catatan milik kelas & tahun ajaran Guru
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE c.id_catatan = ? AND c.id_kelas = ? AND c.id_tahun_ajaran = ?'); // Prepared statement (anti SQL Injection)
        $st->execute([$id, $idKelas, $idTahun]);
        $r = $st->fetch();
        return $r === false ? null : $this->rapikan($r);
    }

    /**
     * Untuk Wali Murid (read-only): catatan siswa pada token di tahun ajaran aktif, terbaru di atas.
     * Hanya tanggal, jenis_pelanggaran, dan catatan; TANPA id_guru/nama Guru/id_kelas (FR-DIS-06).
     * $bulan opsional berformat YYYY-MM (sudah divalidasi controller).
     * @return array<int, array{tanggal:string, jenis_pelanggaran:string, catatan:string}>
     */
    public function untukSiswa(int $idSiswa, int $idTahun, ?string $bulan): array // Ambil riwayat kedisiplinan 1 siswa untuk Wali (filter opsional per bulan)
    {
        $sql = 'SELECT tanggal, jenis_pelanggaran, catatan FROM catatan_kedisiplinan WHERE id_siswa = ? AND id_tahun_ajaran = ?';
        $p   = [$idSiswa, $idTahun];
        if ($bulan !== null) { // Filter rentang 1 bulan penuh (>= tgl 1 bulan ini dan < tgl 1 bulan depan)
            $awal = new \DateTimeImmutable($bulan . '-01');
            $sql .= ' AND tanggal >= ? AND tanggal < ?';
            $p[] = $awal->format('Y-m-d');
            $p[] = $awal->modify('first day of next month')->format('Y-m-d');
        }
        $st = $this->db->prepare($sql . ' ORDER BY tanggal DESC, id_catatan DESC'); // Prepared statement (anti SQL Injection) | [LIVE EDIT ORDER BY] Terbaru di atas
        $st->execute($p);
        return $st->fetchAll();
    }

    public function buat(int $idKelas, int $idTahun, int $idGuru, array $d): int // Insert catatan kedisiplinan baru & kembalikan id_catatan
    {
        $st = $this->db->prepare( // Prepared statement INSERT (anti SQL Injection)
            'INSERT INTO catatan_kedisiplinan (id_siswa, id_guru, id_kelas, id_tahun_ajaran, tanggal, jenis_pelanggaran, catatan)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([$d['id_siswa'], $idGuru, $idKelas, $idTahun, $d['tanggal'], $d['jenis_pelanggaran'], $d['catatan']]);
        return (int) $this->db->lastInsertId();
    }

    public function ubah(int $id, array $changes): void // Update parsial kolom yang diizinkan (via SqlHelper + prepared statement)
    {
        SqlHelper::update($this->db, 'catatan_kedisiplinan', 'id_catatan', $id, $changes, self::KOLOM_UBAH);
    }

    private function rapikan(array $r): array // Casting kolom ID menjadi integer untuk respons JSON
    {
        $r['id_catatan'] = (int) $r['id_catatan'];
        $r['id_siswa']   = (int) $r['id_siswa'];
        return $r;
    }
}
