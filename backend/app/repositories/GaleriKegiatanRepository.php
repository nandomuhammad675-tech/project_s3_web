<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Helpers\SqlHelper;
use PDO;

/** Foto kegiatan: terkait event (id_event) atau mandiri (id_event NULL, mis. foto fasilitas). */
final class GaleriKegiatanRepository
{
    private const SELECT = 'SELECT id_galeri, id_event, file_gambar, keterangan FROM galeri_kegiatan'; // Query dasar tabel galeri_kegiatan

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /** Admin. $idEvent: angka = galeri event itu; $mandiri true = hanya id_event NULL. */
    public function daftar(?int $idEvent, bool $mandiri, int $limit, int $offset): array // Ambil daftar foto kegiatan Admin (filter event / mandiri + paginasi)
    {
        [$where, $params] = $this->filter($idEvent, $mandiri);
        $st = $this->db->prepare(self::SELECT . $where . ' ORDER BY id_galeri DESC LIMIT ? OFFSET ?'); // Prepared statement (anti SQL Injection) | [LIVE EDIT ORDER BY] Foto terbaru di atas
        $i = 1;
        foreach ($params as $p) {
            $st->bindValue($i++, $p, PDO::PARAM_INT); // Bind parameter id_event sebagai integer
        }
        $st->bindValue($i++, $limit, PDO::PARAM_INT); // Bind LIMIT sebagai integer
        $st->bindValue($i, $offset, PDO::PARAM_INT); // Bind OFFSET sebagai integer
        $st->execute();
        return array_map([$this, 'rapikan'], $st->fetchAll());
    }

    public function total(?int $idEvent, bool $mandiri): int // Hitung total foto sesuai filter Admin
    {
        [$where, $params] = $this->filter($idEvent, $mandiri);
        $st = $this->db->prepare('SELECT COUNT(*) FROM galeri_kegiatan' . $where); // Prepared statement COUNT(*) anti SQL Injection
        foreach ($params as $i => $p) {
            $st->bindValue($i + 1, $p, PDO::PARAM_INT);
        }
        $st->execute();
        return (int) $st->fetchColumn();
    }

    /** Publik: hanya galeri mandiri (event membawa galerinya sendiri; tidak tumpang tindih). */
    public function mandiriPublik(int $limit, int $offset): array // Ambil foto kegiatan mandiri (id_event IS NULL) untuk halaman publik
    {
        $st = $this->db->prepare('SELECT id_galeri, file_gambar, keterangan FROM galeri_kegiatan WHERE id_event IS NULL ORDER BY id_galeri DESC LIMIT ? OFFSET ?'); // Prepared statement | [LIVE EDIT ORDER BY] Foto terbaru di atas
        $st->bindValue(1, $limit, PDO::PARAM_INT);
        $st->bindValue(2, $offset, PDO::PARAM_INT);
        $st->execute();
        return array_map(static function (array $r): array { // Casting id_galeri ke int
            $r['id_galeri'] = (int) $r['id_galeri'];
            return $r;
        }, $st->fetchAll());
    }

    public function totalMandiri(): int // Hitung total foto mandiri (id_event IS NULL) untuk paginasi publik
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM galeri_kegiatan WHERE id_event IS NULL')->fetchColumn();
    }

    /** @param int[] $idEvent @return array<int, array> id_event => daftar foto */
    public function untukEvent(array $idEvent): array // Ambil foto untuk banyak event sekaligus dalam 1 query (WHERE IN, anti N+1)
    {
        if (!$idEvent) {
            return [];
        }
        $in = implode(',', array_fill(0, count($idEvent), '?')); // Buat placeholder "?,?,?" sesuai jumlah id_event (anti SQL Injection)
        $st = $this->db->prepare("SELECT id_galeri, id_event, file_gambar, keterangan FROM galeri_kegiatan WHERE id_event IN ($in) ORDER BY id_galeri"); // Prepared statement | [LIVE EDIT ORDER BY] Urut foto event dari yang terlama -> terbaru
        $st->execute(array_values($idEvent));
        $hasil = [];
        foreach ($st->fetchAll() as $r) { // Kelompokkan daftar foto berdasarkan kunci id_event
            $hasil[(int) $r['id_event']][] = ['id_galeri' => (int) $r['id_galeri'], 'file_gambar' => $r['file_gambar'], 'keterangan' => $r['keterangan']];
        }
        return $hasil;
    }

    public function cari(int $id): ?array // Cari 1 foto galeri berdasarkan id_galeri
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE id_galeri = ?'); // Prepared statement (anti SQL Injection)
        $st->execute([$id]);
        $r = $st->fetch();
        return $r === false ? null : $this->rapikan($r);
    }

    /** id_event tidak ada => FK 1452 => 422. */
    public function buat(?int $idEvent, string $file, ?string $keterangan): int // Insert foto galeri baru & kembalikan id_galeri
    {
        $st = $this->db->prepare('INSERT INTO galeri_kegiatan (id_event, file_gambar, keterangan) VALUES (?, ?, ?)'); // Prepared statement INSERT
        $st->execute([$idEvent, $file, $keterangan]);
        return (int) $this->db->lastInsertId();
    }

    public function ubah(int $id, array $changes): void // Update galeri kegiatan via SqlHelper (whitelist + prepared statement)
    {
        SqlHelper::update($this->db, 'galeri_kegiatan', 'id_galeri', $id, $changes, ['id_event', 'file_gambar', 'keterangan']);
    }

    public function hapus(int $id): void // Hapus 1 foto galeri berdasarkan id_galeri
    {
        $st = $this->db->prepare('DELETE FROM galeri_kegiatan WHERE id_galeri = ?'); // Prepared statement DELETE
        $st->execute([$id]);
    }

    private function filter(?int $idEvent, bool $mandiri): array // Susun klausa WHERE filter id_event atau mode mandiri (id_event IS NULL)
    {
        if ($idEvent !== null) {
            return [' WHERE id_event = ?', [$idEvent]];
        }
        return [$mandiri ? ' WHERE id_event IS NULL' : '', []];
    }

    private function rapikan(array $r): array // Casting id_galeri (int) dan id_event (int|null) untuk JSON
    {
        $r['id_galeri'] = (int) $r['id_galeri'];
        $r['id_event']  = $r['id_event'] === null ? null : (int) $r['id_event'];
        return $r;
    }
}
