<?php
declare(strict_types=1);

namespace App\Helpers;

/** Log ke storage/logs/app.log. Jangan pernah mencatat password, token, atau NISN lengkap. */
final class LogHelper // Helper pencatat log sederhana ke file storage/logs/app.log (jangan catat data sensitif)
{
    public static function error(string $message): void // Catat kejadian gagal/kesalahan sistem (level ERROR)
    {
        self::write('ERROR', $message);
    }

    public static function info(string $message): void // Catat informasi/aktivitas normal sistem (level INFO)
    {
        self::write('INFO', $message);
    }

    private static function write(string $level, string $message): void // Tulis 1 baris log dengan timestamp + kunci file
    {
        $file = dirname(__DIR__, 2) . '/storage/logs/app.log'; // Path file log di backend/storage/logs/app.log
        $line = sprintf("[%s] %s: %s\n", date('Y-m-d H:i:s'), $level, str_replace(["\r", "\n"], ' ', $message)); // Format "[waktu] LEVEL: pesan" (newline jadi spasi agar tetap 1 baris)
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX); // Tambah di akhir file (FILE_APPEND) + kunci eksklusif (LOCK_EX) agar aman saat paralel
    }
}
