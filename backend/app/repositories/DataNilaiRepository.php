<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/** Nilai UH/ASTS/ASAS. Mendukung scope Wali Kelas (1 kelas) maupun Guru Mapel (lintas kelas untuk 1 mapel). */
final class DataNilaiRepository
{
    private const SELECT = 'SELECT n.id_nilai, n.id_siswa, s.nama_siswa, n.id_kelas, k.nama_kelas, k.tingkat_kelas,
                n.id_mapel, m.nama_mapel, m.jenis_pengampu, n.semester, n.id_guru,
                n.jenis_penilaian AS jenis, n.nomor_uh, n.nilai_angka AS nilai
            FROM data_nilai n
            JOIN data_siswa s ON s.id_siswa = n.id_siswa
            JOIN kelas k ON k.id_kelas = n.id_kelas
            JOIN mata_pelajaran m ON m.id_mapel = n.id_mapel';

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /** @param array{id_mapel?:?int, semester?:?string, id_siswa?:?int, id_kelas?:?int} $f */
    public function daftar(?int $idKelas, int $idTahun, array $f, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($idKelas, $idTahun, $f);
        $st = $this->db->prepare(
            self::SELECT . $where . " ORDER BY k.tingkat_kelas, k.nama_kelas, m.nama_mapel, n.semester, s.nama_siswa,
                FIELD(n.jenis_penilaian, 'UH', 'ASTS', 'ASAS'), n.nomor_uh LIMIT ? OFFSET ?"
        );
        $i = 1;
        foreach ($params as $p) {
            $st->bindValue($i++, $p);
        }
        $st->bindValue($i++, $limit, PDO::PARAM_INT);
        $st->bindValue($i, $offset, PDO::PARAM_INT);
        $st->execute();
        return array_map([$this, 'rapikan'], $st->fetchAll());
    }

    public function total(?int $idKelas, int $idTahun, array $f): int
    {
        [$where, $params] = $this->filter($idKelas, $idTahun, $f);
        $st = $this->db->prepare('SELECT COUNT(*) FROM data_nilai n' . $where);
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    public function cari(int $id, int $idKelas, int $idTahun): ?array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE n.id_nilai = ? AND n.id_kelas = ? AND n.id_tahun_ajaran = ?');
        $st->execute([$id, $idKelas, $idTahun]);
        $r = $st->fetch();
        return $r === false ? null : $this->rapikan($r);
    }

    public function cariByTahun(int $id, int $idTahun): ?array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE n.id_nilai = ? AND n.id_tahun_ajaran = ?');
        $st->execute([$id, $idTahun]);
        $r = $st->fetch();
        return $r === false ? null : $this->rapikan($r);
    }

    /** nomor_uh null untuk ASTS/ASAS. Kolom virtual nomor_uh_kunci diisi database. */
    public function buat(int $idKelas, int $idTahun, int $idGuru, array $d): int
    {
        $st = $this->db->prepare(
            'INSERT INTO data_nilai (id_siswa, id_kelas, id_mapel, id_tahun_ajaran, semester, id_guru, jenis_penilaian, nomor_uh, nilai_angka)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $d['id_siswa'], $idKelas, $d['id_mapel'], $idTahun, $d['semester'], $idGuru,
            $d['jenis'], $d['jenis'] === 'UH' ? $d['nomor_uh'] : null, $d['nilai'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function ubahNilai(int $id, int $nilai): void
    {
        $st = $this->db->prepare('UPDATE data_nilai SET nilai_angka = ? WHERE id_nilai = ?');
        $st->execute([$nilai, $id]);
    }

    public function hapus(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM data_nilai WHERE id_nilai = ?');
        $st->execute([$id]);
    }

    public function ada(int $idSiswa, int $idMapel, int $idTahun, string $semester, string $jenis, ?int $nomorUh): bool
    {
        $st = $this->db->prepare(
            'SELECT 1 FROM data_nilai WHERE id_siswa = ? AND id_mapel = ? AND id_tahun_ajaran = ? AND semester = ?
               AND jenis_penilaian = ? AND IFNULL(nomor_uh, 0) = ? LIMIT 1'
        );
        $st->execute([$idSiswa, $idMapel, $idTahun, $semester, $jenis, $nomorUh ?? 0]);
        return $st->fetchColumn() !== false;
    }

    /** Penempatan aktif siswa pada tahun ajaran tertentu (untuk menentukan kelas siswa saat Guru Mapel input nilai). */
    public function kelasSiswaAktif(int $idSiswa, int $idTahun): ?array
    {
        $st = $this->db->prepare(
            "SELECT r.id_kelas, k.nama_kelas, k.tingkat_kelas
             FROM riwayat_kelas r
             JOIN data_siswa s ON s.id_siswa = r.id_siswa AND s.status_siswa = 'aktif'
             JOIN kelas k ON k.id_kelas = r.id_kelas
             WHERE r.id_siswa = ? AND r.id_tahun_ajaran = ? LIMIT 1"
        );
        $st->execute([$idSiswa, $idTahun]);
        $r = $st->fetch();
        return $r === false ? null : [
            'id_kelas'      => (int) $r['id_kelas'],
            'nama_kelas'    => (string) $r['nama_kelas'],
            'tingkat_kelas' => (int) $r['tingkat_kelas'],
        ];
    }

    /** Nilai satu siswa pada tahun ajaran tertentu, untuk Wali (read-only). */
    public function untukSiswa(int $idSiswa, int $idTahun, ?string $semester): array
    {
        $sql = 'SELECT n.id_mapel, m.nama_mapel, n.semester, n.jenis_penilaian AS jenis, n.nomor_uh, n.nilai_angka AS nilai
                FROM data_nilai n JOIN mata_pelajaran m ON m.id_mapel = n.id_mapel
                WHERE n.id_siswa = ? AND n.id_tahun_ajaran = ?';
        $p = [$idSiswa, $idTahun];
        if ($semester !== null) {
            $sql .= ' AND n.semester = ?';
            $p[] = $semester;
        }
        $st = $this->db->prepare($sql . " ORDER BY m.nama_mapel, n.id_mapel, FIELD(n.semester, 'ganjil', 'genap'),
                FIELD(n.jenis_penilaian, 'UH', 'ASTS', 'ASAS'), n.nomor_uh");
        $st->execute($p);
        return array_map(function (array $r): array {
            $r['id_mapel'] = (int) $r['id_mapel'];
            $r['nilai']    = (int) $r['nilai'];
            $r['nomor_uh'] = $r['nomor_uh'] === null ? null : (int) $r['nomor_uh'];
            return $r;
        }, $st->fetchAll());
    }

    private function filter(?int $idKelas, int $idTahun, array $f): array
    {
        $w = ['n.id_tahun_ajaran = ?'];
        $p = [$idTahun];
        $kelas = $idKelas ?? ($f['id_kelas'] ?? null);
        if ($kelas !== null) {
            $w[] = 'n.id_kelas = ?';
            $p[] = (int) $kelas;
        }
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

    private function rapikan(array $r): array
    {
        foreach (['id_nilai', 'id_siswa', 'id_kelas', 'tingkat_kelas', 'id_mapel', 'id_guru', 'nilai'] as $k) {
            $r[$k] = (int) $r[$k];
        }
        $r['nomor_uh'] = $r['nomor_uh'] === null ? null : (int) $r['nomor_uh'];
        return $r;
    }
}
