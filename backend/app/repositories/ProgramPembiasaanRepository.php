<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/** Enam program pembiasaan (Senin-Sabtu). Baris diisi data awal; hari tidak dapat diubah. */
// Repository tabel program_pembiasaan (daftar admin, whitelist publik, dan update konten).
final class ProgramPembiasaanRepository
{
    // Query kolom lengkap untuk admin (termasuk id_program).
    private const SELECT = "SELECT id_program, hari, nama_program, deskripsi, ikon FROM program_pembiasaan";
    // [LIVE EDIT - ORDER BY] Urutan hari kalender Senin-Sabtu memakai FIELD(...) (bukan urutan abjad); dipakai di daftar() & publik().
    private const URUT   = " ORDER BY FIELD(hari, 'senin','selasa','rabu','kamis','jumat','sabtu')";

    private PDO $db;

    // Terima koneksi PDO atau pakai koneksi default Database::connection().
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    // Ambil semua program pembiasaan terurut Senin-Sabtu untuk admin (query statis tanpa input user).
    public function daftar(): array
    {
        return array_map([$this, 'rapikan'], $this->db->query(self::SELECT . self::URUT)->fetchAll());
    }

    /** Whitelist publik: tanpa id. */
    // Ambil kolom publik saja (tanpa id_program) terurut Senin-Sabtu untuk halaman profil sekolah.
    public function publik(): array
    {
        return $this->db->query("SELECT hari, nama_program, deskripsi, ikon FROM program_pembiasaan" . self::URUT)->fetchAll();
    }

    // Cari 1 program pembiasaan berdasarkan id_program memakai Prepared Statement anti SQL Injection.
    public function cari(int $id): ?array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE id_program = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r === false ? null : $this->rapikan($r);
    }

    // Ubah kolom yang diizinkan (whitelist: nama_program, deskripsi, ikon; hari tetap terkunci) via SqlHelper::update (Prepared Statement).
    public function ubah(int $id, array $changes): void
    {
        \App\Helpers\SqlHelper::update($this->db, 'program_pembiasaan', 'id_program', $id, $changes, ['nama_program', 'deskripsi', 'ikon']);
    }

    // Pastikan id_program bertipe int saat dikembalikan sebagai array.
    private function rapikan(array $r): array
    {
        $r['id_program'] = (int) $r['id_program'];
        return $r;
    }
}
