<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/** Nilai UH/ASTS/ASAS. Semua query dibatasi kelas dan tahun ajaran milik Guru yang login. */
final class DataNilaiRepository
{
    // Query dasar: JOIN data_nilai dengan data_siswa (nama siswa) dan mata_pelajaran (nama mapel)
    private const SELECT = 'SELECT n.id_nilai, n.id_siswa, s.nama_siswa, n.id_mapel, m.nama_mapel, n.semester,
                n.jenis_penilaian AS jenis, n.nomor_uh, n.nilai_angka AS nilai
            FROM data_nilai n
            JOIN data_siswa s ON s.id_siswa = n.id_siswa
            JOIN mata_pelajaran m ON m.id_mapel = n.id_mapel';

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /** @param array{id_mapel:?int, semester:?string, id_siswa:?int} $f */
    public function daftar(int $idKelas, int $idTahun, array $f, int $limit, int $offset): array // Ambil daftar nilai kelas Guru (filter opsional mapel/semester/siswa + paginasi)
    {
        [$where, $params] = $this->filter($idKelas, $idTahun, $f);
        $st = $this->db->prepare( // Prepared statement (anti SQL Injection)
            // [LIVE EDIT ORDER BY] Urut mapel -> semester -> nama siswa -> jenis (UH, ASTS, ASAS) -> nomor_uh
            self::SELECT . $where . " ORDER BY m.nama_mapel, n.semester, s.nama_siswa,
                FIELD(n.jenis_penilaian, 'UH', 'ASTS', 'ASAS'), n.nomor_uh LIMIT ? OFFSET ?"
        );
        $i = 1;
        foreach ($params as $p) {
            $st->bindValue($i++, $p); // Bind parameter filter
        }
        $st->bindValue($i++, $limit, PDO::PARAM_INT); // Bind LIMIT sebagai integer
        $st->bindValue($i, $offset, PDO::PARAM_INT); // Bind OFFSET sebagai integer
        $st->execute();
        return array_map([$this, 'rapikan'], $st->fetchAll());
    }

    public function total(int $idKelas, int $idTahun, array $f): int // Hitung total baris nilai sesuai filter (untuk paginasi)
    {
        [$where, $params] = $this->filter($idKelas, $idTahun, $f);
        $st = $this->db->prepare('SELECT COUNT(*) FROM data_nilai n' . $where); // Prepared statement COUNT(*) anti SQL Injection
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    public function cari(int $id, int $idKelas, int $idTahun): ?array // Cari 1 data nilai milik kelas & tahun ajaran Guru
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE n.id_nilai = ? AND n.id_kelas = ? AND n.id_tahun_ajaran = ?'); // Prepared statement (anti SQL Injection)
        $st->execute([$id, $idKelas, $idTahun]);
        $r = $st->fetch();
        return $r === false ? null : $this->rapikan($r);
    }

    /** nomor_uh null untuk ASTS/ASAS. Kolom virtual nomor_uh_kunci diisi database. */
    public function buat(int $idKelas, int $idTahun, int $idGuru, array $d): int // Insert nilai baru (UH/ASTS/ASAS) & kembalikan id_nilai
    {
        $st = $this->db->prepare( // Prepared statement INSERT (anti SQL Injection)
            'INSERT INTO data_nilai (id_siswa, id_kelas, id_mapel, id_tahun_ajaran, semester, id_guru, jenis_penilaian, nomor_uh, nilai_angka)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $d['id_siswa'], $idKelas, $d['id_mapel'], $idTahun, $d['semester'], $idGuru,
            $d['jenis'], $d['jenis'] === 'UH' ? $d['nomor_uh'] : null, $d['nilai'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function ubahNilai(int $id, int $nilai): void // Update angka nilai berdasarkan id_nilai
    {
        $st = $this->db->prepare('UPDATE data_nilai SET nilai_angka = ? WHERE id_nilai = ?'); // Prepared statement UPDATE
        $st->execute([$nilai, $id]);
    }

    public function hapus(int $id): void // Hapus 1 baris nilai berdasarkan id_nilai
    {
        $st = $this->db->prepare('DELETE FROM data_nilai WHERE id_nilai = ?'); // Prepared statement DELETE
        $st->execute([$id]);
    }

    /** Sudah ada nilai dengan kombinasi unik yang sama? (ASTS/ASAS: satu per siswa-mapel-semester; UH: per nomor) */
    public function ada(int $idSiswa, int $idMapel, int $idTahun, string $semester, string $jenis, ?int $nomorUh): bool // Cek duplikat nilai sebelum INSERT
    {
        $st = $this->db->prepare( // Prepared statement cek duplikat (IFNULL samakan NULL menjadi 0)
            'SELECT 1 FROM data_nilai WHERE id_siswa = ? AND id_mapel = ? AND id_tahun_ajaran = ? AND semester = ?
               AND jenis_penilaian = ? AND IFNULL(nomor_uh, 0) = ? LIMIT 1'
        );
        $st->execute([$idSiswa, $idMapel, $idTahun, $semester, $jenis, $nomorUh ?? 0]);
        return $st->fetchColumn() !== false;
    }

    /**
     * Nilai satu siswa pada tahun ajaran tertentu, untuk Wali (read-only). Hanya kolom yang perlu tampil.
     * @return array<int, array{id_mapel:int, nama_mapel:string, semester:string, jenis:string, nomor_uh:?int, nilai:int}>
     */
    public function untukSiswa(int $idSiswa, int $idTahun, ?string $semester): array // Ambil daftar nilai 1 siswa untuk Wali Murid (JOIN mata_pelajaran)
    {
        $sql = 'SELECT n.id_mapel, m.nama_mapel, n.semester, n.jenis_penilaian AS jenis, n.nomor_uh, n.nilai_angka AS nilai
                FROM data_nilai n JOIN mata_pelajaran m ON m.id_mapel = n.id_mapel
                WHERE n.id_siswa = ? AND n.id_tahun_ajaran = ?';
        $p = [$idSiswa, $idTahun];
        if ($semester !== null) { // Filter opsional semester ganjil/genap
            $sql .= ' AND n.semester = ?';
            $p[] = $semester;
        }
        // Prepared statement (anti SQL Injection) | [LIVE EDIT ORDER BY] Urut mapel -> ganjil/genap -> UH/ASTS/ASAS -> nomor_uh
        $st = $this->db->prepare($sql . " ORDER BY m.nama_mapel, n.id_mapel, FIELD(n.semester, 'ganjil', 'genap'),
                FIELD(n.jenis_penilaian, 'UH', 'ASTS', 'ASAS'), n.nomor_uh");
        $st->execute($p);
        return array_map(function (array $r): array { // Pastikan tipe kolom angka keluar sebagai int
            $r['id_mapel'] = (int) $r['id_mapel'];
            $r['nilai']    = (int) $r['nilai'];
            $r['nomor_uh'] = $r['nomor_uh'] === null ? null : (int) $r['nomor_uh'];
            return $r;
        }, $st->fetchAll());
    }

    private function filter(int $idKelas, int $idTahun, array $f): array // Rakit WHERE wajib kelas & tahun ajaran + filter opsional dengan placeholder ?
    {
        $w = ['n.id_kelas = ?', 'n.id_tahun_ajaran = ?'];
        $p = [$idKelas, $idTahun];
        if (($f['id_mapel'] ?? null) !== null) {
            $w[] = 'n.id_mapel = ?';
            $p[] = (int) $f['id_mapel'];
        }
        if (($f['semester'] ?? null) !== null) {
            $w[] = 'n.semester = ?';
            $p[] = (string) $f['semester'];
        }
        if (($f['id_siswa'] ?? null) !== null) {
            $w[] = 'n.id_siswa = ?';
            $p[] = (int) $f['id_siswa'];
        }
        return [' WHERE ' . implode(' AND ', $w), $p];
    }

    private function rapikan(array $r): array // Casting ID & angka nilai menjadi int untuk JSON
    {
        foreach (['id_nilai', 'id_siswa', 'id_mapel', 'nilai'] as $k) {
            $r[$k] = (int) $r[$k];
        }
        $r['nomor_uh'] = $r['nomor_uh'] === null ? null : (int) $r['nomor_uh'];
        return $r;
    }
}
