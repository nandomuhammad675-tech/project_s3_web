<?php
declare(strict_types=1);

namespace App\Helpers;

/**
 * Pembatas percobaan berbasis berkas (storage/ratelimit/*.json). Skema database tidak punya
 * tabel untuk ini dan sengaja tidak diubah. Cukup untuk skala satu sekolah di satu server.
 * Berkas hanya dibuat saat ada percobaan GAGAL (hit), bukan saat pengecekan.
 */
final class RateLimiter // Pembatas percobaan gagal (anti brute-force login) memakai file JSON di storage/ratelimit/
{
    public static function count(string $key, int $window): int // Hitung jumlah percobaan gagal untuk $key dalam $window detik terakhir
    {
        if (!is_file(self::path($key))) { // Jika belum ada file catatan gagal => langsung 0 (tanpa bikin file)
            return 0;
        }
        $fh = self::open($key); // Buka file tracking untuk kunci $key
        if ($fh === null) { // Jika gagal buka file, anggap 0 agar tidak memblokir sistem
            return 0;
        }
        flock($fh, LOCK_EX); // Kunci eksklusif file agar bacaan akurat saat request bersamaan
        $n = count(self::read($fh, $window)); // Hitung hanya timestamp gagal yang masih dalam jendela $window
        flock($fh, LOCK_UN); // Lepas kunci file
        fclose($fh); // Tutup file
        return $n; // Kembalikan jumlah percobaan gagal aktif
    }

    public static function hit(string $key, int $window): void // Catat 1 percobaan gagal baru (simpan timestamp saat ini ke JSON)
    {
        $fh = self::open($key); // Buka/buat file JSON catatan gagal
        if ($fh === null) {
            return;
        }
        flock($fh, LOCK_EX); // Kunci file selama proses baca-tambah-tulis (cegah race condition)
        $hits = self::read($fh, $window); // Ambil daftar timestamp gagal lama yang belum kedaluwarsa
        $hits[] = time(); // Tambahkan timestamp Unix saat ini
        ftruncate($fh, 0); // Kosongkan isi file lama
        rewind($fh); // Pindahkan kursor ke awal file
        fwrite($fh, (string) json_encode($hits)); // Tulis ulang array timestamp sebagai JSON
        fflush($fh); // Paksa flush buffer ke disk sebelum membuka kunci
        flock($fh, LOCK_UN); // Lepas kunci file
        fclose($fh); // Tutup file

        if (random_int(1, 50) === 1) { // Peluang 1/50 (2%): jalankan pembersihan berkala file lawas > 24 jam
            self::purge();
        }
    }

    public static function clear(string $key): void // Reset hitungan percobaan gagal (dipanggil saat login berhasil)
    {
        @unlink(self::path($key)); // Hapus file catatan milik $key
    }

    private static function dir(): string // Kembalikan path folder backend/storage/ratelimit (buat jika belum ada)
    {
        $dir = dirname(__DIR__, 2) . '/storage/ratelimit';
        if (!is_dir($dir)) { // Buat direktori otomatis jika belum tersedia
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    private static function path(string $key): string // Ubah $key (mis. IP/username) jadi nama file aman memakai hash SHA-1
    {
        return self::dir() . '/' . sha1($key) . '.json';
    }

    /** @return resource|null */
    private static function open(string $key) // Buka/buat file mode c+ (baca-tulis tanpa menghapus isi saat dibuka)
    {
        $fh = @fopen(self::path($key), 'c+');
        if ($fh === false) { // Jika gagal (mis. izin folder salah), catat ke app.log
            LogHelper::error('RateLimiter: tidak dapat membuka berkas di storage/ratelimit (cek izin tulis).');
            return null;
        }
        return $fh;
    }

    /** @param resource $fh */
    private static function read($fh, int $window): array // Baca isi JSON lalu saring hanya timestamp dalam $window detik terakhir
    {
        rewind($fh); // Baca dari awal file
        $raw  = stream_get_contents($fh); // Ambil seluruh teks JSON
        $data = json_decode($raw === false || $raw === '' ? '[]' : $raw, true); // Decode ke array (kosong => [])
        $cut  = time() - $window; // Batas waktu kedaluwarsa (sliding window)
        return array_values(array_filter( // Buang timestamp yang sudah melewati batas $window
            is_array($data) ? $data : [],
            static fn($t): bool => is_int($t) && $t > $cut
        ));
    }

    private static function purge(): void // Bersihkan file .json yang tidak berubah lebih dari 86400 detik (24 jam)
    {
        foreach (glob(self::dir() . '/*.json') ?: [] as $f) {
            if (@filemtime($f) < time() - 86400) { // Cek waktu modifikasi terakhir > 1 hari lalu
                @unlink($f); // Hapus file kadaluwarsa
            }
        }
    }
}
