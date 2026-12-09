<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Helpers\Pagination;
use App\Helpers\Validasi;
use App\Repositories\AkunPenggunaRepository;
use App\Repositories\DataGuruRepository;
use App\Validators\AkunValidator;
use App\Validators\GuruValidator;

/** Data Guru dan akun internalnya dikelola bersama (FR-GURU-01). Semua Guru adalah wali kelas (tanpa guru pengampu). */
// Peran service: CRUD master Guru & akun loginnya oleh Admin (1 transaksi terpadu), plus daftar Guru untuk publik.
final class GuruService
{
    private DataGuruRepository $repo;
    private AkunPenggunaRepository $akunRepo;

    public function __construct(?DataGuruRepository $repo = null, ?AkunPenggunaRepository $akunRepo = null)
    {
        $this->repo     = $repo ?? new DataGuruRepository();
        $this->akunRepo = $akunRepo ?? new AkunPenggunaRepository();
    }

    public function daftar(?string $q, array $p): array // Daftar Guru berpaginasi untuk Admin (mendukung pencarian nama/NIP)
    {
        return Pagination::hasil($this->repo->daftar($q, $p['limit'], $p['offset']), $this->repo->total($q), $p);
    }

    /** Untuk GET /api/public/guru. */
    public function publik(): array // Daftar Guru versi publik (hanya informasi non-sensitif)
    {
        return $this->repo->publik();
    }

    public function detail(int $id): array // Detail 1 Guru; lempar 404 jika tidak ditemukan
    {
        return ($this->repo->cari($id) ?? throw HttpException::notFound('Guru tidak ditemukan.'))->toArray();
    }

    /** Membuat akun (role guru) dan data Guru dalam satu transaksi. */
    public function buat(array $in): array // Buat akun login role 'guru' sekaligus profil data_guru (khusus Admin)
    {
        $v = new Validasi($in);
        $username = AkunValidator::username($v); // Validasi username akun login
        $password = AkunValidator::password($v, 'password'); // Validasi password awal
        $d = GuruValidator::bidang($v, true); // Validasi semua field wajib profil Guru
        $v->selesai(); // Lempar 422 jika ada input tidak valid

        // 1 transaksi atomik: akun & data_guru harus sama-sama sukses atau rollback (duplikat username/NIP -> 409 UNIQUE)
        $idGuru = Database::transaksi(function () use ($username, $password, $d): int {
            $idUser = $this->akunRepo->buat((string) $username, password_hash((string) $password, PASSWORD_DEFAULT), 'guru'); // 1. Buat akun role guru
            return $this->repo->buat($idUser, $d); // 2. Simpan data_guru yang terhubung ke id_user
        });

        return $this->detail((int) $idGuru);
    }

    /** Ubah parsial: hanya kolom yang dikirim. Username/password/status akun lewat /api/admin/akun. */
    public function ubah(int $id, array $in): array // Ubah parsial biodata Guru (khusus Admin; bukan kredensial akun)
    {
        $this->detail($id); // Pastikan Guru ada (404 jika tidak ditemukan)
        $v = new Validasi($in);
        $d = GuruValidator::bidang($v, false); // Validasi parsial kolom yang dikirim
        $v->selesai(); // Lempar 422 jika invalid

        $this->repo->ubah($id, $d); // Simpan perubahan biodata (duplikat NIP -> 409 via UNIQUE DB)
        return $this->detail($id);
    }

    /**
     * Hapus Guru: ditolak (409) bila masih menjadi wali kelas pada tahun ajaran mana pun, dan oleh database
     * (1451 => 409) bila sudah punya data akademik; dalam kasus itu nonaktifkan akunnya. Bila berhasil,
     * data_guru dihapus lebih dulu, baru akunnya (urutan TDD §5.3).
     */
    public function hapus(int $id): void // Hapus Guru beserta akunnya bila belum terkait kelas/data akademik (khusus Admin)
    {
        $g = $this->repo->cari($id) ?? throw HttpException::notFound('Guru tidak ditemukan.'); // 404 jika Guru tidak ada

        // Guard bisnis: tidak boleh dihapus jika masih tercatat sebagai wali kelas di tahun ajaran mana pun -> 409
        if ($this->repo->adaKelasWali($id)) {
            throw HttpException::conflict('Guru masih menjadi wali kelas. Lepas penetapan wali pada kelas terlebih dahulu.');
        }

        // 1 transaksi: hapus child (data_guru) dulu, baru parent (akun_pengguna); jika ada FK akademik -> 409 & rollback
        Database::transaksi(function () use ($id, $g): void {
            $this->repo->hapus($id); // 1. Hapus profil data_guru (FK 1451 -> 409 bila sudah pernah input nilai/absensi/disiplin)
            $this->akunRepo->hapusAkunGuru($g->idUser); // 2. Hapus akun login miliknya
        });
    }
}
