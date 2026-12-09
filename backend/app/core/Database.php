<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Core; // Namespace folder app/core/

use PDO; // Import class koneksi database bawaan PHP (PDO)

/** Satu koneksi PDO per request. Semua query WAJIB prepared statement (NFR-SEC-04). */
final class Database // Pengelola koneksi MySQL & transaksi DB
{
    private static ?PDO $pdo = null; // Simpan 1 koneksi PDO (pola Singleton biar tidak buka koneksi berkali-kali)

    public static function connection(): PDO // Ambil koneksi PDO aktif (buat baru hanya sekali per request)
    {
        if (self::$pdo === null) { // Jika belum terhubung di request ini
            $c = Config::get('database'); // Baca konfigurasi host, port, nama DB, user, password dari config/database.php
            $dsn = sprintf( // Susun string alamat koneksi MySQL (DSN)
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $c['host'], $c['port'], $c['name'], $c['charset']
            );
            self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [ // Buat koneksi PDO ke MySQL
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Error SQL lempar Exception -> ditangkap ErrorHandler
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Hasil query otomatis berupa array asosiatif ['kolom' => nilai]
                PDO::ATTR_EMULATE_PREPARES   => false, // WAJIB false: Prepared Statement asli MySQL (ANTI SQL INJECTION)
                // timestamp di skema memakai UTC (si_kesa_v9.sql: time_zone +00:00).
                // sql_mode ketat: nilai tidak valid (enum di luar daftar, angka/teks melebihi kolom) DITOLAK database,
                // bukan dipotong diam-diam. Bawaan my.ini XAMPP tidak ketat (hasil tests/Database/uji_skema.php).
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00', sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'",
            ]);
        }
        return self::$pdo; // Kembalikan koneksi PDO
    }

    /**
     * Jalankan $fn dalam satu transaksi (All-or-Nothing): semua berhasil (commit) atau semua dibatalkan (rollback).
     * Exception dilempar ulang agar tetap diproses ErrorHandler.
     */
    public static function transaksi(callable $fn): mixed
    {
        $pdo = self::connection(); // Ambil koneksi PDO
        $pdo->beginTransaction(); // Mulai transaksi (perubahan belum permanen)
        try {
            $hasil = $fn($pdo); // Jalankan seluruh proses/query di dalam callback $fn
            $pdo->commit(); // Semua sukses -> simpan permanen ke database
            return $hasil; // Kembalikan hasil fungsi
        } catch (\Throwable $e) { // Jika ada 1 saja error di tengah proses
            if ($pdo->inTransaction()) { // Pastikan transaksi masih aktif
                $pdo->rollBack(); // Batalkan SEMUA perubahan (data tidak setengah tersimpan)
            }
            throw $e; // Lempar ulang error agar ErrorHandler kirim respons JSON yang sesuai
        }
    }
}
