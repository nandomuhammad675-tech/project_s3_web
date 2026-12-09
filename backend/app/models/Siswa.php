<?php
declare(strict_types=1);

namespace App\Models;

// Model entitas ringkas immutable (readonly) untuk identitas inti siswa (dipakai antara lain di AuthService & WaliMiddleware).
final class Siswa
{
    public function __construct(
        // ID unik siswa (Primary Key id_siswa; disimpan di klaim "id_siswa" pada JWT Wali)
        public readonly int $idSiswa,
        // Nama lengkap siswa
        public readonly string $namaSiswa,
        // NISN resmi siswa (pengenal login portal Wali Murid)
        public readonly string $nisn,
        // Status kesiswaan saat ini ('baru', 'aktif', 'lulus', atau 'pindah')
        public readonly string $status   // baru | aktif | lulus | pindah
    ) {}

    // Helper: mengembalikan true jika siswa berstatus 'aktif' (hanya siswa aktif yang boleh diakses portal Wali)
    public function aktif(): bool
    {
        return $this->status === 'aktif';
    }
}
