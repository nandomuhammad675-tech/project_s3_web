<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Middleware; // Namespace folder app/middleware/

use App\Core\HttpException; // Untuk lempar 401/403
use App\Core\Request; // Untuk ambil data 'auth' & titip data 'guru'
use App\Repositories\DataGuruRepository; // Untuk cari profil guru, kelas wali, & tahun ajaran aktif dari DB

/**
 * Scope Guru (TDD §3.1, §4). Dijalankan SETELAH AuthMiddleware('guru').
 * Kelas Guru SELALU diambil dari database (kelas.id_guru_wali pada tahun ajaran aktif),
 * tidak pernah dari parameter, body, atau klaim token (AC-15).
 *
 *   [GuruMiddleware::class]               => wajib punya kelas, bila tidak 403
 *   [GuruMiddleware::class, 'opsional']   => tetap lanjut dengan kelas = null (untuk GET /api/guru/me)
 */
final class GuruMiddleware // Penjaga scope Guru (ANTI-IDOR: cegah Guru ubah/intip data kelas lain)
{
    public function __construct(private string $mode = 'wajib') {} // Mode default 'wajib' punya kelas ('opsional' khusus /api/guru/me)

    public function handle(Request $req): void // Dijalankan setelah AuthMiddleware
    {
        $auth = $req->get('auth'); // Ambil data akun hasil verifikasi AuthMiddleware
        if (!is_array($auth)) { // Jaga-jaga jika salah urutan pemasangan middleware
            throw HttpException::unauthorized();   // Tolak 401
        }

        $k = (new DataGuruRepository())->konteksAktif((int) $auth['id_user']); // Ambil id_guru, id_kelas, & id_tahun_ajaran langsung dari DB
        if ($k === null) { // Jika akun user ini belum terhubung ke baris data_guru
            throw HttpException::forbidden('Akun ini belum memiliki data guru.'); // Tolak 403
        }

        if ($this->mode !== 'opsional' && $k['id_kelas'] === null) { // Jika rute mewajibkan kelas, tapi guru belum jadi wali kelas aktif
            throw HttpException::forbidden( // Tolak 403 dengan pesan sesuai penyebabnya
                $k['id_tahun_ajaran'] === null
                    ? 'Belum ada tahun ajaran aktif.' // Belum ada tahun ajaran aktif
                    : 'Anda belum ditetapkan sebagai wali kelas pada tahun ajaran aktif.' // Guru belum ditugaskan sebagai wali kelas
            );
        }

        $req->set('guru', $k); // Titip konteks aman (id_guru, id_kelas, id_tahun_ajaran, semester) ke $req untuk Controller/Service
    }
}
