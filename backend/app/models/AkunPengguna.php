<?php
declare(strict_types=1);

namespace App\Models;

/** Baris akun_pengguna (Admin/Guru). Wali Murid tidak punya akun. */
// Model entitas immutable (readonly) untuk 1 baris tabel akun_pengguna; dipakai AuthService & AuthMiddleware saat login/verifikasi JWT.
final class AkunPengguna
{
    public function __construct(
        // ID unik akun pengguna (Primary Key id_user; disimpan di klaim "sub" pada JWT internal)
        public readonly int $idUser,
        // Username login akun internal (Admin/Guru)
        public readonly string $username,
        // Hash kata sandi (bcrypt/Argon2, bukan teks asli) untuk dicek password_verify()
        public readonly string $kataSandiHash,
        // Peran akses di database ('admin' atau 'guru'); sumber kebenaran otorisasi di AuthMiddleware
        public readonly string $role,            // admin | guru
        // Status akun ('aktif' atau 'nonaktif'); akun nonaktif langsung ditolak 401
        public readonly string $statusAkun,      // aktif | nonaktif
        // Timestamp Unix (detik) terakhir password diubah/direset; token terbit sebelum waktu ini otomatis ditolak 401
        public readonly ?int $kataSandiDiubahTs  // epoch detik; null = belum pernah diubah
    ) {}

    // Helper: mengembalikan true jika status akun masih 'aktif' (diizinkan login & mengakses API)
    public function aktif(): bool
    {
        return $this->statusAkun === 'aktif';
    }
}
