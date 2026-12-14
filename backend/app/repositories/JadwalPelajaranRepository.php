<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Helpers\SqlHelper;
use PDO;

/**
 * Jadwal pelajaran dikelola Admin memakai slot_jam_pelajaran.
 * Dibaca (read-only) oleh Guru Kelas, Guru Mapel, dan Wali Murid.
 */
final class JadwalPelajaranRepository
{
    private const KOLOM_UBAH = ['id_kelas', 'id_tahun_ajaran', 'semester', 'id_mapel', 'id_guru', 'id_slot', 'hari', 'jam_mulai', 'jam_selesai', 'keterangan'];

    private const SELECT = 'SELECT j.id_jadwal, j.id_kelas, k.nama_kelas, k.tingkat_kelas,
                j.id_tahun_ajaran, j.semester, j.id_mapel, m.kode_mapel, m.nama_mapel, m.jenis_pengampu,
                j.id_guru, COALESCE(g.nama_guru, gw.nama_guru) AS nama_guru,
                j.id_slot, s.urutan AS urutan_slot, s.nama_slot,
                j.hari, j.jam_mulai, j.jam_selesai, j.keterangan
            FROM jadwal_pelajaran j
            JOIN kelas k ON k.id_kelas = j.id_kelas
            JOIN mata_pelajaran m ON m.id_mapel = j.id_mapel
            LEFT JOIN data_guru g ON g.id_guru = j.id_guru
            LEFT JOIN data_guru gw ON gw.id_guru = k.id_guru_wali
            LEFT JOIN slot_jam_pelajaran s ON s.id_slot = j.id_slot';

    private const URUT_HARI = "FIELD(j.hari, 'senin','selasa','rabu','kamis','jumat','sabtu')";

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /** Daftar jadwal untuk Admin (filter fleksibel: id_tahun_ajaran, id_kelas, semester, hari, id_guru). */
    public function daftarAdmin(array $f, int $limit, int $offset): array
    {
        [$where, $params] = $this->filterAdmin($f);
        $st = $this->db->prepare(
            self::SELECT . $where . ' ORDER BY j.semester, ' . self::URUT_HARI . ', COALESCE(s.urutan, 99), j.jam_mulai, k.tingkat_kelas, k.nama_kelas LIMIT ? OFFSET ?'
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

    public function totalAdmin(array $f): int
    {
        [$where, $params] = $this->filterAdmin($f);
        $st = $this->db->prepare('SELECT COUNT(*) FROM jadwal_pelajaran j' . $where);
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    public function cariById(int $id): ?array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE j.id_jadwal = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r === false ? null : $this->rapikan($r);
    }

    /** Daftar jadwal per kelas (untuk Wali Kelas & Wali Murid). */
    public function daftarKelas(int $idKelas, int $idTahun, ?string $semester, ?string $hari, int $limit = 200, int $offset = 0): array
    {
        return $this->daftarAdmin([
            'id_kelas'        => $idKelas,
            'id_tahun_ajaran' => $idTahun,
            'semester'        => $semester,
            'hari'            => $hari,
        ], $limit, $offset);
    }

    public function totalKelas(int $idKelas, int $idTahun, ?string $semester, ?string $hari): int
    {
        return $this->totalAdmin([
            'id_kelas'        => $idKelas,
            'id_tahun_ajaran' => $idTahun,
            'semester'        => $semester,
            'hari'            => $hari,
        ]);
    }

    /** Daftar jadwal mengajar Guru Mapel lintas semua kelas pada tahun ajaran aktif. */
    public function daftarGuruMapel(int $idGuru, int $idMapel, int $idTahun, ?string $semester, ?string $hari, int $limit = 200, int $offset = 0): array
    {
        $w = ['j.id_tahun_ajaran = ?', '(j.id_guru = ? OR (j.id_guru IS NULL AND j.id_mapel = ?))'];
        $p = [$idTahun, $idGuru, $idMapel];
        if ($semester !== null) {
            $w[] = 'j.semester = ?';
            $p[] = $semester;
        }
        if ($hari !== null) {
            $w[] = 'j.hari = ?';
            $p[] = $hari;
        }
        $where = ' WHERE ' . implode(' AND ', $w);
        $st = $this->db->prepare(
            self::SELECT . $where . ' ORDER BY j.semester, ' . self::URUT_HARI . ', COALESCE(s.urutan, 99), j.jam_mulai, k.tingkat_kelas, k.nama_kelas LIMIT ? OFFSET ?'
        );
        $i = 1;
        foreach ($p as $val) {
            $st->bindValue($i++, $val);
        }
        $st->bindValue($i++, $limit, PDO::PARAM_INT);
        $st->bindValue($i, $offset, PDO::PARAM_INT);
        $st->execute();
        return array_map([$this, 'rapikan'], $st->fetchAll());
    }

    public function totalGuruMapel(int $idGuru, int $idMapel, int $idTahun, ?string $semester, ?string $hari): int
    {
        $w = ['j.id_tahun_ajaran = ?', '(j.id_guru = ? OR (j.id_guru IS NULL AND j.id_mapel = ?))'];
        $p = [$idTahun, $idGuru, $idMapel];
        if ($semester !== null) {
            $w[] = 'j.semester = ?';
            $p[] = $semester;
        }
        if ($hari !== null) {
            $w[] = 'j.hari = ?';
            $p[] = $hari;
        }
        $st = $this->db->prepare('SELECT COUNT(*) FROM jadwal_pelajaran j WHERE ' . implode(' AND ', $w));
        $st->execute($p);
        return (int) $st->fetchColumn();
    }

    public function buat(array $d): int
    {
        $st = $this->db->prepare(
            'INSERT INTO jadwal_pelajaran (id_kelas, id_tahun_ajaran, semester, id_mapel, id_guru, id_slot, hari, jam_mulai, jam_selesai, keterangan)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $d['id_kelas'],
            $d['id_tahun_ajaran'],
            $d['semester'],
            $d['id_mapel'],
            $d['id_guru'] ?? null,
            $d['id_slot'] ?? null,
            $d['hari'],
            $d['jam_mulai'],
            $d['jam_selesai'],
            $d['keterangan'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function ubah(int $id, array $changes): void
    {
        SqlHelper::update($this->db, 'jadwal_pelajaran', 'id_jadwal', $id, $changes, self::KOLOM_UBAH);
    }

    public function hapus(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM jadwal_pelajaran WHERE id_jadwal = ?');
        $st->execute([$id]);
    }

    /** Hapus semua jadwal pada satu kelas + tahun + semester (untuk simpan grid batch). */
    public function cariPadaSlot(int $idKelas, int $idTahun, string $semester, string $hari, int $idSlot): ?array
    {
        $st = $this->db->prepare(
            self::SELECT . ' WHERE j.id_kelas = ? AND j.id_tahun_ajaran = ? AND j.semester = ? AND j.hari = ? AND j.id_slot = ? LIMIT 1'
        );
        $st->execute([$idKelas, $idTahun, $semester, $hari, $idSlot]);
        $r = $st->fetch();
        return $r === false ? null : $this->rapikan($r);
    }

    /** Bentrok di kelas yang sama pada hari & semester yang sama (berdasarkan slot atau irisan jam). */
    public function bentrokKelas(int $idKelas, int $idTahun, string $semester, string $hari, ?int $idSlot, string $mulai, string $selesai, ?int $kecuali): ?array
    {
        $st = $this->db->prepare(
            self::SELECT . ' WHERE j.id_kelas = ? AND j.id_tahun_ajaran = ? AND j.semester = ? AND j.hari = ?
                AND ((? IS NOT NULL AND j.id_slot = ?) OR (j.jam_mulai < ? AND j.jam_selesai > ?))
                AND j.id_jadwal <> ? LIMIT 1'
        );
        $st->execute([$idKelas, $idTahun, $semester, $hari, $idSlot, $idSlot, $selesai, $mulai, $kecuali ?? 0]);
        $r = $st->fetch();
        return $r === false ? null : $this->rapikan($r);
    }

    /** Bentrok Guru Mapel: guru yang sama mengajar di kelas lain pada hari, semester, & slot/jam yang sama. */
    public function bentrokGuru(int $idGuru, int $idTahun, string $semester, string $hari, ?int $idSlot, string $mulai, string $selesai, ?int $kecuali): ?array
    {
        $st = $this->db->prepare(
            self::SELECT . ' WHERE j.id_guru = ? AND j.id_tahun_ajaran = ? AND j.semester = ? AND j.hari = ?
                AND ((? IS NOT NULL AND j.id_slot = ?) OR (j.jam_mulai < ? AND j.jam_selesai > ?))
                AND j.id_jadwal <> ? LIMIT 1'
        );
        $st->execute([$idGuru, $idTahun, $semester, $hari, $idSlot, $idSlot, $selesai, $mulai, $kecuali ?? 0]);
        $r = $st->fetch();
        return $r === false ? null : $this->rapikan($r);
    }

    private function filterAdmin(array $f): array
    {
        $w = [];
        $p = [];
        if (($f['id_tahun_ajaran'] ?? null) !== null) {
            $w[] = 'j.id_tahun_ajaran = ?';
            $p[] = (int) $f['id_tahun_ajaran'];
        }
        if (($f['id_kelas'] ?? null) !== null) {
            $w[] = 'j.id_kelas = ?';
            $p[] = (int) $f['id_kelas'];
        }
        if (($f['semester'] ?? null) !== null) {
            $w[] = 'j.semester = ?';
            $p[] = (string) $f['semester'];
        }
        if (($f['hari'] ?? null) !== null) {
            $w[] = 'j.hari = ?';
            $p[] = (string) $f['hari'];
        }
        if (($f['id_guru'] ?? null) !== null) {
            $w[] = 'j.id_guru = ?';
            $p[] = (int) $f['id_guru'];
        }
        return [$w ? ' WHERE ' . implode(' AND ', $w) : '', $p];
    }

    private function rapikan(array $r): array
    {
        foreach (['id_jadwal', 'id_kelas', 'tingkat_kelas', 'id_tahun_ajaran', 'id_mapel'] as $k) {
            $r[$k] = (int) $r[$k];
        }
        $r['id_guru']     = $r['id_guru'] === null ? null : (int) $r['id_guru'];
        $r['id_slot']     = $r['id_slot'] === null ? null : (int) $r['id_slot'];
        $r['urutan_slot'] = $r['urutan_slot'] === null ? null : (int) $r['urutan_slot'];
        return $r;
    }
}
