<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Helpers\Validasi;
use App\Models\TahunAjaran;
use App\Repositories\TahunAjaranRepository;
use App\Validators\TahunAjaranValidator;

// Service manajemen tahun ajaran, perpindahan semester berjalan (ganjil -> genap), dan aktivasi tahun ajaran.
final class TahunAjaranService
{
    private TahunAjaranRepository $repo;

    public function __construct(?TahunAjaranRepository $repo = null)
    {
        $this->repo = $repo ?? new TahunAjaranRepository();
    }

    // Ambil seluruh data tahun ajaran dalam format array.
    public function daftar(): array
    {
        return array_map(static fn(TahunAjaran $t): array => $t->toArray(), $this->repo->daftar());
    }

    // Ambil detail 1 tahun ajaran; lempar 404 jika tidak ditemukan.
    public function detail(int $id): array
    {
        return $this->ambil($id)->toArray();
    }

    // Buat tahun ajaran baru (default non-aktif, semester ganjil): validasi format nama (422), nama ganda ditolak DB (409).
    /** Tahun ajaran baru: belum aktif, semester ganjil. Aktivasi lewat aktifkan(). */
    public function buat(array $in): array
    {
        $v = new Validasi($in);
        $nama = TahunAjaranValidator::nama($v, true);
        $v->selesai();

        $id = $this->repo->buat((string) $nama);
        return $this->detail($id);
    }

    // Ubah nama & semester: ganti semester hanya di tahun AKTIF, satu arah ganjil -> genap, wajib konfirmasi_semester = true (422).
    /**
     * Ubah nama dan/atau semester berjalan. Semester: hanya pada tahun ajaran AKTIF, hanya ganjil ke genap,
     * dan wajib konfirmasi_semester = true (FR-TA-01, BR-31). Nilai sama dengan yang sekarang diabaikan.
     */
    public function ubah(int $id, array $in): array
    {
        $t = $this->ambil($id);

        $v = new Validasi($in);
        $nama     = $v->ada('nama_tahun') ? TahunAjaranValidator::nama($v, true) : null;
        $semester = $v->ada('semester_aktif') ? $v->enum('semester_aktif', 'Semester', ['ganjil', 'genap'], true) : null;
        $v->selesai();

        $ubahSemester = $semester !== null && $semester !== $t->semesterAktif;
        if ($ubahSemester) {
            if (!$t->statusAktif) {
                throw HttpException::unprocessable('Semester berjalan hanya dapat diganti pada tahun ajaran yang aktif.');
            }
            if ($t->semesterAktif !== 'ganjil' || $semester !== 'genap') {
                throw HttpException::unprocessable('Semester berjalan hanya dapat maju dari ganjil ke genap.');
            }
            if (($in['konfirmasi_semester'] ?? false) !== true) {
                throw HttpException::unprocessable(
                    'Perubahan semester TIDAK DAPAT DIKEMBALIKAN. Kirim konfirmasi_semester = true untuk melanjutkan.',
                    ['konfirmasi_semester' => 'Konfirmasi wajib bernilai true.']
                );
            }
        }

        // Transaksi DB agar pembaruan nama tahun ajaran dan semester berjalan tersimpan secara atomik.
        Database::transaksi(function () use ($id, $t, $nama, $semester, $ubahSemester): void {
            if ($nama !== null && $nama !== $t->namaTahun) {
                $this->repo->ubahNama($id, $nama);
            }
            if ($ubahSemester) {
                $this->repo->ubahSemester($id, (string) $semester);
            }
        });

        return $this->detail($id);
    }

    // Hapus tahun ajaran: tolak 409 jika sedang aktif atau masih memiliki kelas/riwayat/data lain di DB (FK 1451 => 409).
    public function hapus(int $id): void
    {
        $t = $this->ambil($id);
        if ($t->statusAktif) {
            throw HttpException::conflict('Tahun ajaran aktif tidak dapat dihapus.');
        }
        // Bila masih ada kelas/riwayat/data lain, database menolak (1451) dan ErrorHandler membalas 409.
        $this->repo->hapus($id);
    }

    // Aktivasi tahun ajaran: tolak 422 jika sudah aktif atau belum ada log kenaikan kelas (kecuali tahun pertama), lalu tukar status via transaksi.
    /**
     * Aktivasi (FR-TA-04, BR-23): tahun ajaran PERTAMA (belum ada yang aktif) boleh langsung diaktifkan;
     * selanjutnya hanya setelah kenaikan kelas ke tahun tersebut dijalankan. Dua langkah dalam satu transaksi.
     */
    public function aktifkan(int $id): array
    {
        $t = $this->ambil($id);
        if ($t->statusAktif) {
            throw HttpException::unprocessable('Tahun ajaran ini sudah aktif.');
        }
        if ($this->repo->aktif() !== null && !$this->repo->adaLogPromosiKeTahun($id)) {
            throw HttpException::unprocessable('Kenaikan kelas ke tahun ajaran ini belum dijalankan. Jalankan kenaikan kelas terlebih dahulu.');
        }

        // Transaksi DB 2 tahap: nonaktifkan semua dulu baru aktifkan target agar tidak bentrok UNIQUE aktif_flag.
        Database::transaksi(function () use ($id): void {
            $this->repo->nonaktifkanSemua();   // satu UPDATE yang menukar keduanya dapat bentrok dengan UNIQUE aktif_flag
            $this->repo->aktifkan($id);
        });

        return $this->detail($id);
    }

    // Helper ambil entitas TahunAjaran berdasarkan ID; lempar 404 jika tidak ditemukan.
    private function ambil(int $id): TahunAjaran
    {
        return $this->repo->cari($id) ?? throw HttpException::notFound('Tahun ajaran tidak ditemukan.');
    }
}
