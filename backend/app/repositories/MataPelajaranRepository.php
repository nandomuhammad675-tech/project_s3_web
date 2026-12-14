<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/** Master mata pelajaran dengan kategori (wajib/pilihan), jenis pengampu (guru_kelas/guru_mapel), dan tingkat berlaku (1-6). */
final class MataPelajaranRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /** @return int[] */
    public static function parseTingkat(?string $csv): array
    {
        if ($csv === null || trim($csv) === '') {
            return [1, 2, 3, 4, 5, 6];
        }
        $out = [];
        foreach (explode(',', $csv) as $p) {
            $n = (int) trim($p);
            if ($n >= 1 && $n <= 6) {
                $out[$n] = $n;
            }
        }
        ksort($out);
        return array_values($out);
    }

    /** @param int[] $tingkat */
    public static function formatTingkat(array $tingkat): string
    {
        $unik = [];
        foreach ($tingkat as $t) {
            $n = (int) $t;
            if ($n >= 1 && $n <= 6) {
                $unik[$n] = $n;
            }
        }
        ksort($unik);
        return implode(',', array_values($unik));
    }

    public function daftar(int $limit, int $offset, ?string $jenisPengampu = null, ?int $tingkat = null): array
    {
        [$where, $params] = $this->filter($jenisPengampu, $tingkat);
        $st = $this->db->prepare(
            'SELECT id_mapel, kode_mapel, nama_mapel, kategori, jenis_pengampu, tingkat_berlaku
             FROM mata_pelajaran' . $where . ' ORDER BY nama_mapel, id_mapel LIMIT ? OFFSET ?'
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

    public function total(?string $jenisPengampu = null, ?int $tingkat = null): int
    {
        [$where, $params] = $this->filter($jenisPengampu, $tingkat);
        $st = $this->db->prepare('SELECT COUNT(*) FROM mata_pelajaran' . $where);
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    public function cari(int $id): ?array
    {
        $st = $this->db->prepare(
            'SELECT id_mapel, kode_mapel, nama_mapel, kategori, jenis_pengampu, tingkat_berlaku
             FROM mata_pelajaran WHERE id_mapel = ?'
        );
        $st->execute([$id]);
        $r = $st->fetch();
        return $r === false ? null : $this->rapikan($r);
    }

    public function buat(?string $kode, string $nama, string $kategori, string $jenisPengampu, string $tingkatCsv): int
    {
        $st = $this->db->prepare(
            'INSERT INTO mata_pelajaran (kode_mapel, nama_mapel, kategori, jenis_pengampu, tingkat_berlaku)
             VALUES (?, ?, ?, ?, ?)'
        );
        $st->execute([$kode, $nama, $kategori, $jenisPengampu, $tingkatCsv]);
        return (int) $this->db->lastInsertId();
    }

    public function ubah(int $id, ?string $kode, string $nama, string $kategori, string $jenisPengampu, string $tingkatCsv): void
    {
        $st = $this->db->prepare(
            'UPDATE mata_pelajaran
             SET kode_mapel = ?, nama_mapel = ?, kategori = ?, jenis_pengampu = ?, tingkat_berlaku = ?
             WHERE id_mapel = ?'
        );
        $st->execute([$kode, $nama, $kategori, $jenisPengampu, $tingkatCsv, $id]);
    }

    public function hapus(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM mata_pelajaran WHERE id_mapel = ?');
        $st->execute([$id]);
    }

    /** Apakah masih ada Guru Mapel yang menunjuk mapel ini? */
    public function adaGuruPengampu(int $idMapel): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM data_guru WHERE id_mapel = ? LIMIT 1');
        $st->execute([$idMapel]);
        return $st->fetchColumn() !== false;
    }

    /** Peta id_mapel => nama guru mapel aktif pertama (untuk info tampilan wali kelas). */
    public function petaNamaGuruMapel(): array
    {
        $rows = $this->db->query(
            "SELECT g.id_mapel, g.nama_guru
             FROM data_guru g
             JOIN akun_pengguna a ON a.id_user = g.id_user AND a.status_akun = 'aktif'
             WHERE g.tipe_guru = 'guru_mapel' AND g.id_mapel IS NOT NULL
             ORDER BY g.id_guru"
        )->fetchAll();
        $peta = [];
        foreach ($rows as $r) {
            $id = (int) $r['id_mapel'];
            $peta[$id] ??= [];
            $peta[$id][] = (string) $r['nama_guru'];
        }
        return $peta;
    }

    private function filter(?string $jenisPengampu, ?int $tingkat): array
    {
        $w = [];
        $p = [];
        if ($jenisPengampu !== null) {
            $w[] = 'jenis_pengampu = ?';
            $p[] = $jenisPengampu;
        }
        if ($tingkat !== null) {
            $w[] = 'FIND_IN_SET(?, tingkat_berlaku) > 0';
            $p[] = (string) $tingkat;
        }
        return [$w ? ' WHERE ' . implode(' AND ', $w) : '', $p];
    }

    private function rapikan(array $r): array
    {
        $r['id_mapel']        = (int) $r['id_mapel'];
        $r['kategori']        = (string) ($r['kategori'] ?? 'wajib');
        $r['jenis_pengampu']  = (string) ($r['jenis_pengampu'] ?? 'guru_kelas');
        $r['tingkat_berlaku'] = self::parseTingkat($r['tingkat_berlaku'] ?? null);
        return $r;
    }
}
