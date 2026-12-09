<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Core; // Namespace folder app/core/

use App\Helpers\LogHelper; // Helper pencatat log error ke storage/logs/app.log
use App\Helpers\ResponseHelper; // Helper pengirim balasan JSON seragam

/**
 * Semua error berakhir di sini. Klien TIDAK PERNAH menerima stack trace, SQL, atau
 * credential (NFR-SEC-06); detail teknis hanya ke storage/logs/app.log.
 * Pemetaan kode error MySQL mengikuti TDD §10.1.
 */
final class ErrorHandler // Penangkap error global agar output API selalu JSON bersih
{
    public static function register(): void // Daftarkan handler ini di awal request (public/index.php)
    {
        ini_set('display_errors', '0'); // Matikan tampilan error mentah PHP ke browser/klien
        error_reporting(E_ALL); // Tetap laporkan semua level error secara internal

        set_error_handler(static function (int $no, string $str, string $file, int $line): bool { // Ubah warning/notice PHP jadi Exception
            if ($no & (E_DEPRECATED | E_USER_DEPRECATED)) { // Abaikan peringatan fitur usang (deprecated)
                return true;
            }
            if (!(error_reporting() & $no)) { // Hormati operator @ (error suppression)
                return false;
            }
            throw new \ErrorException($str, 0, $no, $file, $line); // Lempar sebagai ErrorException agar masuk handle()
        });

        set_exception_handler([self::class, 'handle']); // Semua Exception yang tak tertangkap otomatis masuk handle()
    }

    public static function handle(\Throwable $e): void // Ubah Exception jadi respons JSON dengan kode HTTP tepat
    {
        if ($e instanceof HttpException) { // Jika error bisnis/validasi yang memang disengaja (400/401/403/404/409/422/429)
            ResponseHelper::error($e->getMessage(), $e->status, $e->errors); // Kirim pesan + status HTTP + detail kolom error
            return;
        }

        if ($e instanceof \PDOException) { // Jika error berasal dari database MySQL
            $driverCode = (int) ($e->errorInfo[1] ?? 0); // Ambil kode error numerik asli MySQL
            switch ($driverCode) {
                case 1062: // Duplicate entry (melanggar UNIQUE KEY)
                    ResponseHelper::error('Data sudah ada (duplikat).', 409); // Balas 409 Conflict
                    return;
                case 1451: // Gagal hapus baris karena masih dipakai Foreign Key tabel lain
                    ResponseHelper::error('Data tidak dapat dihapus karena masih terkait data lain. Gunakan status nonaktif.', 409); // Balas 409 Conflict
                    return;
                case 1452: // Gagal insert/update karena ID referensi Foreign Key tidak ada
                    ResponseHelper::error('Referensi data tidak ditemukan.', 422); // Balas 422 Unprocessable
                    return;
                case 3819:  // Pelanggaran aturan CHECK constraint di MySQL
                case 4025:  // Pelanggaran aturan CHECK constraint di MariaDB
                    ResponseHelper::error('Data tidak memenuhi aturan validasi.', 422); // Balas 422 Unprocessable
                    return;
            }
        }

        // Error tak terduga (bug kode/DB mati): simpan detail di log server, sembunyikan dari klien
        LogHelper::error(get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        ResponseHelper::error('Terjadi kesalahan pada server.', 500); // Kirim 500 generik (tidak bocor stack trace)
    }
}
