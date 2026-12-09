<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\AkunPenggunaRepository;
use App\Validators\AkunValidator;

/** Manajemen akun internal oleh Admin (FR-AUTH-10, FR-AUTH-12). Akun tidak pernah dihapus. */
// Peran service: pengelolaan akun internal khusus Admin (daftar, buat Admin baru, aktif/nonaktif, reset password).
final class AkunService
{
    private AkunPenggunaRepository $repo;

    public function __construct(?AkunPenggunaRepository $repo = null)
    {
        $this->repo = $repo ?? new AkunPenggunaRepository();
    }

    public function daftar(array $p): array // Daftar seluruh akun internal berpaginasi
    {
        return Pagination::hasil($this->repo->daftar($p['limit'], $p['offset']), $this->repo->total(), $p);
    }

    /** Hanya akun Admin; akun Guru dibuat bersama data Guru (FR-GURU-01). */
    public function buat(array $in): array // Buat akun Admin baru
    {
        $v = new Validasi($in);
        $username = AkunValidator::username($v); // Validasi format & panjang username
        $password = AkunValidator::password($v, 'password'); // Validasi aturan password (min. panjang)
        $role     = $v->enum('role', 'Role', ['admin', 'guru'], false) ?? 'admin'; // Default role = 'admin'
        $v->selesai(); // Lempar 422 jika ada input tidak valid

        // Aturan bisnis: akun Guru tidak boleh dibuat terpisah tanpa profil Guru -> tolak 422
        if ($role !== 'admin') {
            throw HttpException::unprocessable(
                'Akun Guru dibuat bersama data Guru melalui /api/admin/guru. Endpoint ini hanya untuk akun Admin.',
                ['role' => 'Hanya role admin yang dapat dibuat di sini.']
            );
        }

        // Simpan hash password bcrypt; username duplikat otomatis ditolak 409 oleh constraint UNIQUE DB
        $id = $this->repo->buat((string) $username, password_hash((string) $password, PASSWORD_DEFAULT), 'admin');
        return (array) $this->repo->ringkas($id); // Kembalikan data ringkas akun (tanpa hash password)
    }

    public function ubahStatus(int $idPemanggil, int $idTarget, array $in): array // Aktifkan atau nonaktifkan akun lain
    {
        $v = new Validasi($in);
        $status = $v->enum('status_akun', 'Status akun', ['aktif', 'nonaktif'], true); // Wajib 'aktif' atau 'nonaktif'
        $v->selesai(); // Lempar 422 jika invalid

        // Transaksi + penguncian baris (FOR UPDATE) agar cek admin aktif terakhir bebas race condition
        Database::transaksi(function () use ($idPemanggil, $idTarget, $status): void {
            // kunci dulu, baru periksa: dua permintaan bersamaan tidak boleh sama-sama lolos
            $adminAktif = $this->repo->hitungAdminAktifKunci(); // Hitung admin aktif sambil mengunci baris di DB
            $target = $this->repo->cariById($idTarget) ?? throw HttpException::notFound('Akun tidak ditemukan.'); // 404 jika akun tak ada

            if ($status === 'nonaktif') {
                // Batasan hak akses: Admin dilarang menonaktifkan dirinya sendiri -> 422
                if ($idTarget === $idPemanggil) {
                    throw HttpException::unprocessable('Anda tidak dapat menonaktifkan akun Anda sendiri.');
                }
                // Guard sistem: minimal harus selalu tersisa 1 Admin aktif -> 422 jika ini yang terakhir
                if ($target->role === 'admin' && $target->aktif() && $adminAktif <= 1) {
                    throw HttpException::unprocessable('Tidak dapat menonaktifkan Admin aktif terakhir.');
                }
            }
            // Sengaja TIDAK memeriksa apakah Guru masih menjadi wali kelas (keputusan URS Lampiran B butir 5);
            // kelas dengan wali nonaktif ditolak saat kenaikan kelas.
            $this->repo->ubahStatus($idTarget, (string) $status); // Update status akun di DB
        });

        return (array) $this->repo->ringkas($idTarget);
    }

    /** Reset password akun LAIN tanpa password lama. Akun sendiri harus lewat PUT /api/auth/password. */
    public function resetPassword(int $idPemanggil, int $idTarget, array $in): void // Reset paksa password akun lain oleh Admin
    {
        $v = new Validasi($in);
        $password = AkunValidator::password($v, 'password_baru'); // Validasi password baru
        $v->selesai(); // Lempar 422 jika invalid

        // Batasan hak akses: tidak boleh reset akun sendiri tanpa verifikasi password lama -> 422
        if ($idTarget === $idPemanggil) {
            throw HttpException::unprocessable(
                'Reset oleh Admin tidak dapat dipakai untuk akun sendiri. Gunakan PUT /api/auth/password dengan password lama.'
            );
        }
        if ($this->repo->cariById($idTarget) === null) {
            throw HttpException::notFound('Akun tidak ditemukan.'); // 404 jika target tidak ditemukan
        }
        // Simpan hash baru (sekaligus menginvalidasi token lama target lewat timestamp perubahan password)
        $this->repo->ubahPassword($idTarget, password_hash((string) $password, PASSWORD_DEFAULT));
    }
}
