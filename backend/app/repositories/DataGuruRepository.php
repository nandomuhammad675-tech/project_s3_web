<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Helpers\Pagination;
use App\Helpers\SqlHelper;
use App\Models\Guru;
use PDO;

final class DataGuruRepository
{
    private const KOLOM_UBAH = ['nip', 'nama_guru', 'tipe_guru', 'id_mapel', 'jabatan', 'foto_profil', 'email', 'no_telepon'];

    /** Guru + akun + mapel ampu + kelas yang diwalikan pada tahun ajaran AKTIF (bila ada). */
    private const SELECT = "SELECT g.id_guru, g.id_user, a.username, a.status_akun, g.nip, g.nama_guru,
                g.tipe_guru, g.id_mapel, m.nama_mapel, g.jabatan,
                g.foto_profil, g.email, g.no_telepon, k.id_kelas AS id_kelas_aktif, k.nama_kelas AS kelas_aktif
            FROM data_guru g
            JOIN akun_pengguna a ON a.id_user = g.id_user
            LEFT JOIN mata_pelajaran m ON m.id_mapel = g.id_mapel
            LEFT JOIN kelas k ON k.id_guru_wali = g.id_guru
                 AND k.id_tahun_ajaran = (SELECT id_tahun_ajaran FROM tahun_ajaran WHERE status_aktif = 1 LIMIT 1)";

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /** @return array<int, array> */
    public function daftar(?string $q, int $limit, int $offset, ?string $tipe = null): array
    {
        [$where, $params] = $this->filter($q, $tipe);
        $st = $this->db->prepare(self::SELECT . $where . ' ORDER BY g.nama_guru, g.id_guru LIMIT ? OFFSET ?');
        $i = 1;
        foreach ($params as $p) {
            $st->bindValue($i++, $p);
        }
        $st->bindValue($i++, $limit, PDO::PARAM_INT);
        $st->bindValue($i, $offset, PDO::PARAM_INT);
        $st->execute();
        return array_map(static fn(array $r): array => Guru::dariBaris($r)->toArray(), $st->fetchAll());
    }

    public function total(?string $q, ?string $tipe = null): int
    {
        [$where, $params] = $this->filter($q, $tipe);
        $st = $this->db->prepare('SELECT COUNT(*) FROM data_guru g' . $where);
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    public function cari(int $id): ?Guru
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE g.id_guru = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r === false ? null : Guru::dariBaris($r);
    }

    /** Daftar guru mapel aktif untuk mapel tertentu. */
    public function daftarByMapel(int $idMapel): array
    {
        $st = $this->db->prepare(
            "SELECT g.id_guru, g.nama_guru, g.jabatan
             FROM data_guru g
             JOIN akun_pengguna a ON a.id_user = g.id_user AND a.status_akun = 'aktif'
             WHERE g.tipe_guru = 'guru_mapel' AND g.id_mapel = ?
             ORDER BY g.id_guru"
        );
        $st->execute([$idMapel]);
        return array_map(static function (array $r): array {
            $r['id_guru'] = (int) $r['id_guru'];
            return $r;
        }, $st->fetchAll());
    }

    /** @param array $d kolom data_guru (kunci yang tidak ada dianggap NULL) */
    public function buat(int $idUser, array $d): int
    {
        $st = $this->db->prepare(
            'INSERT INTO data_guru (id_user, nip, nama_guru, tipe_guru, id_mapel, jabatan, foto_profil, email, no_telepon)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $idUser,
            $d['nip'] ?? null,
            $d['nama_guru'],
            $d['tipe_guru'] ?? 'guru_kelas',
            $d['id_mapel'] ?? null,
            $d['jabatan'] ?? null,
            $d['foto_profil'] ?? null,
            $d['email'] ?? null,
            $d['no_telepon'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function ubah(int $id, array $changes): void
    {
        SqlHelper::update($this->db, 'data_guru', 'id_guru', $id, $changes, self::KOLOM_UBAH);
    }

    public function hapus(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM data_guru WHERE id_guru = ?');
        $st->execute([$id]);
    }

    /** Guru menjadi wali kelas mana pun (tahun ajaran mana pun)? */
    public function adaKelasWali(int $id): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM kelas WHERE id_guru_wali = ? LIMIT 1');
        $st->execute([$id]);
        return $st->fetchColumn() !== false;
    }

    /** Guru menjadi wali kelas pada tahun ajaran aktif? */
    public function kelasWaliAktif(int $id): ?array
    {
        $st = $this->db->prepare(
            'SELECT k.id_kelas, k.nama_kelas, k.tingkat_kelas, k.id_tahun_ajaran
             FROM kelas k
             JOIN tahun_ajaran t ON t.id_tahun_ajaran = k.id_tahun_ajaran AND t.status_aktif = 1
             WHERE k.id_guru_wali = ? LIMIT 1'
        );
        $st->execute([$id]);
        $r = $st->fetch();
        return $r === false ? null : [
            'id_kelas'        => (int) $r['id_kelas'],
            'nama_kelas'      => (string) $r['nama_kelas'],
            'tingkat_kelas'   => (int) $r['tingkat_kelas'],
            'id_tahun_ajaran' => (int) $r['id_tahun_ajaran'],
        ];
    }

    /**
     * Konteks Guru yang sedang login: data guru (termasuk tipe_guru & mapel) + tahun ajaran aktif + kelas wali.
     */
    public function konteksAktif(int $idUser): ?array
    {
        $st = $this->db->prepare(
            'SELECT g.id_guru, g.nama_guru, g.nip, g.tipe_guru, g.id_mapel, g.jabatan,
                    g.email, g.no_telepon, g.foto_profil,
                    m.kode_mapel, m.nama_mapel, m.kategori AS kategori_mapel, m.tingkat_berlaku,
                    t.id_tahun_ajaran, t.nama_tahun, t.semester_aktif,
                    k.id_kelas, k.nama_kelas, k.tingkat_kelas
             FROM data_guru g
             LEFT JOIN mata_pelajaran m ON m.id_mapel = g.id_mapel
             LEFT JOIN tahun_ajaran t ON t.status_aktif = 1
             LEFT JOIN kelas k ON k.id_guru_wali = g.id_guru AND k.id_tahun_ajaran = t.id_tahun_ajaran
             WHERE g.id_user = ? LIMIT 1'
        );
        $st->execute([$idUser]);
        $r = $st->fetch();
        if ($r === false) {
            return null;
        }
        return [
            'id_guru'         => (int) $r['id_guru'],
            'nama_guru'       => (string) $r['nama_guru'],
            'nip'             => $r['nip'],
            'tipe_guru'       => (string) ($r['tipe_guru'] ?? 'guru_kelas'),
            'id_mapel'        => $r['id_mapel'] === null ? null : (int) $r['id_mapel'],
            'kode_mapel'      => $r['kode_mapel'],
            'nama_mapel'      => $r['nama_mapel'],
            'tingkat_berlaku' => $r['id_mapel'] === null ? [] : MataPelajaranRepository::parseTingkat($r['tingkat_berlaku'] ?? null),
            'jabatan'         => $r['jabatan'],
            'email'           => $r['email'],
            'no_telepon'      => $r['no_telepon'],
            'foto_profil'     => $r['foto_profil'],
            'id_tahun_ajaran' => $r['id_tahun_ajaran'] === null ? null : (int) $r['id_tahun_ajaran'],
            'nama_tahun'      => $r['nama_tahun'],
            'semester'        => $r['semester_aktif'],
            'id_kelas'        => $r['id_kelas'] === null ? null : (int) $r['id_kelas'],
            'nama_kelas'      => $r['nama_kelas'],
            'tingkat_kelas'   => $r['tingkat_kelas'] === null ? null : (int) $r['tingkat_kelas'],
        ];
    }

    /**
     * Profil publik (FR-WEB-01): nama, NIP, tipe_guru, jabatan, foto, dan ekskul.
     * Tanpa email/telepon. Hanya Guru berakun aktif.
     */
    public function publik(): array
    {
        $rows = $this->db->query(
            "SELECT g.id_guru, g.nama_guru, g.nip, g.tipe_guru, g.jabatan, g.foto_profil
             FROM data_guru g JOIN akun_pengguna a ON a.id_user = g.id_user AND a.status_akun = 'aktif'
             ORDER BY FIELD(g.tipe_guru, 'kepala_sekolah', 'guru_kelas', 'guru_mapel', 'staf'), g.nama_guru, g.id_guru"
        )->fetchAll();

        $peta = [];
        $st = $this->db->query(
            'SELECT ge.id_guru, e.nama_ekskul FROM guru_ekskul ge JOIN ekstrakurikuler e ON e.id_ekskul = ge.id_ekskul
             ORDER BY e.nama_ekskul, e.id_ekskul'
        );
        foreach ($st->fetchAll() as $r) {
            $peta[(int) $r['id_guru']][] = $r['nama_ekskul'];
        }

        return array_map(static function (array $r) use ($peta): array {
            $r['ekskul'] = $peta[(int) $r['id_guru']] ?? [];
            unset($r['id_guru']);
            return $r;
        }, $rows);
    }

    private function filter(?string $q, ?string $tipe): array
    {
        $w = [];
        $p = [];
        if ($q !== null && $q !== '') {
            $like = Pagination::like($q);
            $w[] = '(g.nama_guru LIKE ? OR g.nip LIKE ? OR g.jabatan LIKE ?)';
            $p[] = $like;
            $p[] = $like;
            $p[] = $like;
        }
        if ($tipe !== null && $tipe !== '') {
            $w[] = 'g.tipe_guru = ?';
            $p[] = $tipe;
        }
        return [$w ? ' WHERE ' . implode(' AND ', $w) : '', $p];
    }
}
