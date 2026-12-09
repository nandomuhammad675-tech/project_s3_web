<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Core\Config;
use App\Repositories\MediaRepository;

final class FileHelper // Helper kelola gambar upload: buat slug/nama unik, simpan ke folder website, dan hapus file + DB
{
    /** Jenis gambar yang diizinkan = nama folder di website/public/assets/img/. */
    public const JENIS = ['event', 'galeri', 'mading', 'guru', 'ekstrakurikuler', 'program-pembiasaan']; // 6 subfolder kategori gambar yang diizinkan

    /** Pola path gambar yang sah pada kolom gambar. */
    public const POLA_PATH = '#^assets/img/(event|galeri|mading|guru|ekstrakurikuler|program-pembiasaan)/[a-z0-9-]{1,100}\.(jpg|png|webp)$#'; // Regex whitelist path (cegah path traversal & ekstensi ilegal)

    public static function slug(string $s, int $maks = 60): string // Ubah teks jadi slug URL-safe (huruf kecil & strip, maks $maks karakter)
    {
        $s = strtolower((string) (function_exists('iconv') ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) : $s)); // Ubah aksen UTF-8 ke ASCII huruf kecil
        $s = trim((string) preg_replace('/[^a-z0-9]+/', '-', $s), '-'); // Ganti selain huruf/angka jadi "-" dan pangkas strip di tepi
        $s = rtrim(substr($s, 0, $maks), '-'); // Potong sesuai panjang $maks & buang strip tersisa di akhir
        return $s !== '' ? $s : 'umum'; // Fallback "umum" jika hasil slug kosong
    }

    /**
     * Folder public/ milik website (tujuan salinan berkas gambar). Default: ../website/public relatif terhadap
     * folder backend (susunan XAMPP htdocs/si-kesa/{backend,website}). Ubah lewat WEBSITE_PUBLIC_DIR di .env.
     */
    public static function folderWebsite(): string // Tentukan path absolut folder public/ website untuk salinan gambar
    {
        $env = trim((string) Config::env('WEBSITE_PUBLIC_DIR', '')); // Cek override direktori dari .env
        return rtrim($env !== '' ? $env : dirname(__DIR__, 3) . '/website/public', '/\\'); // Default: naik 3 level lalu masuk website/public
    }

    /**
     * Tentukan path baru: assets/img/<jenis>/<nama-event>-<n>.<ext>; n = nomor berikutnya yang belum dipakai
     * (dicek di folder website dan di database). Nama berkas dari klien tidak dipakai.
     */
    public static function pathBaru(string $jenis, string $nama, string $ext): string // Buat path unik baru untuk file gambar (abaikan nama asli dari klien)
    {
        $jenis = in_array($jenis, self::JENIS, true) ? $jenis : 'galeri'; // Jenis di luar daftar putih otomatis masuk folder "galeri"
        $slug  = self::slug($nama !== '' ? $nama : $jenis, 50); // Buat slug dari nama (maks 50 karakter), fallback ke jenis
        $dir   = self::folderWebsite() . '/assets/img/' . $jenis; // Direktori fisik tujuan di website
        $media = new MediaRepository(); // Repo tabel media untuk cek bentrok path di database
        for ($i = 0; $i < 20; $i++) { // Coba hingga 20 kali untuk menjamin nama file unik
            // unik: waktu + acak, jadi nama tidak pernah dipakai ulang walau foto lama dihapus
            $nm   = $slug . '-' . date('ymdHis') . '-' . bin2hex(random_bytes(3)); // Format: slug + tanggal/jam ymdHis + 6 hex acak (3 byte)
            $path = 'assets/img/' . $jenis . '/' . $nm . '.' . $ext; // Susun path relatif untuk disimpan ke DB
            if (!is_file($dir . '/' . $nm . '.' . $ext) && !$media->ada($path)) { // Pastikan belum dipakai di disk maupun di DB
                return $path;
            }
        }
        throw new \RuntimeException('Gagal membuat nama berkas unik.'); // Error 500 jika 20 percobaan tetap bentrok
    }

    /** Tulis salinan berkas ke folder website. @return bool false bila folder tidak dapat ditulis (data tetap ada di database) */
    public static function tulisKeWebsite(string $path, string $data): bool // Salin biner gambar ke folder website/public (gagal => false, tidak batalkan DB)
    {
        if (!preg_match(self::POLA_PATH, $path)) { // Tolak jika path tidak lolos pola whitelist
            return false;
        }
        $file = self::folderWebsite() . '/' . $path; // Path file tujuan lengkap
        $dir  = dirname($file); // Folder induk file
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) { // Buat folder otomatis jika belum ada (izin 0755)
            LogHelper::error('Folder gambar website tidak dapat dibuat: ' . $dir); // Catat kegagalan buat folder ke app.log
            return false;
        }
        if (@file_put_contents($file, $data) === false) { // Tulis isi biner gambar ke disk
            LogHelper::error('Berkas gambar website tidak dapat ditulis: ' . $file); // Catat kegagalan tulis ke app.log
            return false;
        }
        return true; // Berhasil menulis salinan file
    }

    /** Hapus gambar: baris database dan salinan berkas di folder website (hanya path yang sah). */
    public static function hapus(?string $path): void // Hapus gambar dari DB sekaligus file fisiknya di website
    {
        if ($path === null || !preg_match(self::POLA_PATH, $path)) { // Abaikan jika null atau path tidak sah (cegah hapus file sembarangan)
            return;
        }
        (new MediaRepository())->hapus($path); // Hapus data biner/baris media dari database
        $f = self::folderWebsite() . '/' . $path; // Lokasi file fisik di website
        if (is_file($f)) { // Jika salinan fisik ada, hapus dari disk
            @unlink($f);
        }
    }
}
