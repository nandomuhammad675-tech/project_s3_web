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
    private const KOLOM_UBAH = ['nip', 'nama_guru', 'jabatan', 'foto_profil', 'email', 'no_telepon']; // Whitelist kolom profil guru yang boleh diubah

    /** Guru + akun + kelas yang diwalikan pada tahun ajaran AKTIF (bila ada). */
    // JOIN data_guru + akun_pengguna, serta LEFT JOIN kelas wali pada tahun_ajaran aktif
    private const SELECT = "SELECT g.id_guru, g.id_user, a.username, a.status_akun, g.nip, g.nama_guru, g.jabatan,
                g.foto_profil, g.email, g.no_telepon, k.id_kelas AS id_kelas_aktif, k.nama_kelas AS kelas_aktif
            FROM data_guru g
            JOIN akun_pengguna a ON a.id_user = g.id_user
            LEFT JOIN kelas k ON k.id_guru_wali = g.id_guru
                 AND k.id_tahun_ajaran = (SELECT id_tahun_ajaran FROM tahun_ajaran WHERE status_aktif = 1 LIMIT 1)";

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /** @return array<int, array> */
    public function daftar(?string $q, int $limit, int $offset): array // Ambil daftar guru untuk Admin (filter cari nama/NIP + paginasi)
    {
        [$where, $params] = $this->filter($q);
        $st = $this->db->prepare(self::SELECT . $where . ' ORDER BY g.nama_guru, g.id_guru LIMIT ? OFFSET ?'); // Prepared statement (anti SQL Injection) | [LIVE EDIT ORDER BY] Urut nama guru A-Z
        $i = 1;
        foreach ($params as $p) {
            $st->bindValue($i++, $p); // Bind parameter pencarian LIKE
        }
        $st->bindValue($i++, $limit, PDO::PARAM_INT); // Bind LIMIT sebagai integer
        $st->bindValue($i, $offset, PDO::PARAM_INT); // Bind OFFSET sebagai integer
        $st->execute();
        return array_map(static fn(array $r): array => Guru::dariBaris($r)->toArray(), $st->fetchAll());
    }

    public function total(?string $q): int // Hitung total guru sesuai kata kunci pencarian
    {
        [$where, $params] = $this->filter($q);
        $st = $this->db->prepare('SELECT COUNT(*) FROM data_guru g' . $where); // Prepared statement COUNT(*) anti SQL Injection
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    public function cari(int $id): ?Guru // Cari 1 guru beserta info akun & kelas wali aktif by id_guru
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE g.id_guru = ?'); // Prepared statement (anti SQL Injection)
        $st->execute([$id]);
        $r = $st->fetch();
        return $r === false ? null : Guru::dariBaris($r);
    }

    /** @param array $d kolom data_guru (kunci yang tidak ada dianggap NULL) */
    public function buat(int $idUser, array $d): int // Insert data guru baru terhubung ke akun_pengguna.id_user
    {
        $st = $this->db->prepare( // Prepared statement INSERT (anti SQL Injection)
            'INSERT INTO data_guru (id_user, nip, nama_guru, jabatan, foto_profil, email, no_telepon) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $idUser, $d['nip'] ?? null, $d['nama_guru'], $d['jabatan'] ?? null,
            $d['foto_profil'] ?? null, $d['email'] ?? null, $d['no_telepon'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function ubah(int $id, array $changes): void // Update profil guru lewat SqlHelper (whitelist kolom + prepared statement)
    {
        SqlHelper::update($this->db, 'data_guru', 'id_guru', $id, $changes, self::KOLOM_UBAH);
    }

    public function hapus(int $id): void // Hapus baris guru berdasarkan id_guru
    {
        $st = $this->db->prepare('DELETE FROM data_guru WHERE id_guru = ?'); // Prepared statement DELETE (anti SQL Injection)
        $st->execute([$id]);
    }

    /** Guru menjadi wali kelas mana pun (tahun ajaran mana pun)? */
    public function adaKelasWali(int $id): bool // Cek relasi wali kelas sebelum guru boleh dihapus
    {
        $st = $this->db->prepare('SELECT 1 FROM kelas WHERE id_guru_wali = ? LIMIT 1'); // Prepared statement cek keberadaan baris
        $st->execute([$id]);
        return $st->fetchColumn() !== false;
    }

    /**
     * Konteks Guru yang sedang login: data guru + tahun ajaran aktif + kelas yang diwalikan di tahun itu.
     * null = akun ini tidak punya data_guru. id_kelas null = tidak ada tahun aktif / belum jadi wali.
     * @return array{id_guru:int, nama_guru:string, id_tahun_ajaran:?int, nama_tahun:?string, semester:?string,
     *               id_kelas:?int, nama_kelas:?string, tingkat_kelas:?int}|null
     */
    public function konteksAktif(int $idUser): ?array // Ambil konteks kerja Guru login (LEFT JOIN tahun_ajaran aktif & kelas yang diwalikan)
    {
        $st = $this->db->prepare( // Prepared statement (anti SQL Injection)
            'SELECT g.id_guru, g.nama_guru, g.nip, g.email, g.no_telepon, g.foto_profil, t.id_tahun_ajaran, t.nama_tahun, t.semester_aktif,
                    k.id_kelas, k.nama_kelas, k.tingkat_kelas
             FROM data_guru g
             LEFT JOIN tahun_ajaran t ON t.status_aktif = 1
             LEFT JOIN kelas k ON k.id_guru_wali = g.id_guru AND k.id_tahun_ajaran = t.id_tahun_ajaran
             WHERE g.id_user = ? LIMIT 1'
        );
        $st->execute([$idUser]);
        $r = $st->fetch();
        if ($r === false) {
            return null;
        }
        return [ // Casting kolom ID & tingkat menjadi int (atau null bila belum jadi wali)
            'id_guru'         => (int) $r['id_guru'],
            'nama_guru'       => (string) $r['nama_guru'],
            'nip'             => $r['nip'],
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
     * Profil publik (FR-WEB-01): nama, NIP, jabatan, foto, dan nama ekstrakurikuler yang diajar (`ekskul`, array; kosong bila tidak mengajar ekstra);
     * tanpa email/telepon. Hanya Guru berakun aktif.
     */
    public function publik(): array // Ambil daftar profil guru aktif + daftar ekskul bimbingannya untuk website publik
    {
        // Query 1: JOIN data_guru + akun_pengguna aktif (tanpa kontak pribadi)
        $rows = $this->db->query(
            "SELECT g.id_guru, g.nama_guru, g.nip, g.jabatan, g.foto_profil
             FROM data_guru g JOIN akun_pengguna a ON a.id_user = g.id_user AND a.status_akun = 'aktif'
             ORDER BY g.nama_guru, g.id_guru" // [LIVE EDIT ORDER BY] Urut profil guru publik: nama A-Z
        )->fetchAll();

        // Query 2: JOIN guru_ekskul + ekstrakurikuler untuk memetakan daftar ekskul tiap guru
        $peta = [];
        $st = $this->db->query(
            'SELECT ge.id_guru, e.nama_ekskul FROM guru_ekskul ge JOIN ekstrakurikuler e ON e.id_ekskul = ge.id_ekskul
             ORDER BY e.nama_ekskul, e.id_ekskul' // [LIVE EDIT ORDER BY] Urut nama ekskul tiap guru: A-Z
        );
        foreach ($st->fetchAll() as $r) {
            $peta[(int) $r['id_guru']][] = $r['nama_ekskul'];
        }

        return array_map(static function (array $r) use ($peta): array { // Gabungkan array ekskul & sembunyikan id_guru dari respons publik
            $r['ekskul'] = $peta[(int) $r['id_guru']] ?? [];
            unset($r['id_guru']);
            return $r;
        }, $rows);
    }

    private function filter(?string $q): array // Rakit filter pencarian nama_guru atau nip dengan placeholder ? (anti SQL Injection)
    {
        if ($q === null || $q === '') {
            return ['', []];
        }
        $like = Pagination::like($q);
        return [' WHERE (g.nama_guru LIKE ? OR g.nip LIKE ?)', [$like, $like]];
    }
}
