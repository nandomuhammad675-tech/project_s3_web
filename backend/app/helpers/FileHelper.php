<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Core\HttpException;

final class FileHelper
{
    /**
     * Simpan gambar yang sudah divalidasi ke public/uploads dengan nama acak (nama dari klien tidak dipakai).
     * @return string path relatif "uploads/<32 hex>.<ext>" yang disimpan di kolom gambar
     */
    public static function simpanGambar(string $tmp, string $ext): string
    {
<<<<<<< HEAD
        $dir = dirname(__DIR__, 2) . '/public/uploads';
=======
        $env = trim((string) Config::env('WEBSITE_PUBLIC_DIR', ''));
        return rtrim($env !== '' ? $env : dirname(__DIR__, 3) . '/website/public', '/\\');
    }

    /**
     * Tentukan path baru: assets/img/<jenis>/<nama-event>-<n>.<ext>; n = nomor berikutnya yang belum dipakai
     * (dicek di folder website dan di database). Nama berkas dari klien tidak dipakai.
     */
    public static function pathBaru(string $jenis, string $nama, string $ext): string
    {
        $jenis = in_array($jenis, self::JENIS, true) ? $jenis : 'galeri';
        $slug  = self::slug($nama !== '' ? $nama : $jenis, 50);
        $dir   = self::folderWebsite() . '/assets/img/' . $jenis;
        $media = new MediaRepository();
        for ($i = 0; $i < 20; $i++) {
            // unik: waktu + acak, jadi nama tidak pernah dipakai ulang walau foto lama dihapus
            $nm   = $slug . '-' . date('ymdHis') . '-' . bin2hex(random_bytes(3));
            $path = 'assets/img/' . $jenis . '/' . $nm . '.' . $ext;
            if (!is_file($dir . '/' . $nm . '.' . $ext) && !$media->ada($path)) {
                return $path;
            }
        }
        throw new \RuntimeException('Gagal membuat nama berkas unik.');
    }

    /** Tulis salinan berkas ke folder website. @return bool false bila folder tidak dapat ditulis (data tetap ada di database) */
    public static function tulisKeWebsite(string $path, string $data): bool
    {
        if (!preg_match(self::POLA_PATH, $path)) {
            return false;
        }
        $file = self::folderWebsite() . '/' . $path;
        $dir  = dirname($file);
>>>>>>> 2fd33cd28b4c9649b8a65469341bc29225ed4ce9
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            LogHelper::error('Folder unggahan tidak dapat dibuat: ' . $dir);
            throw new \RuntimeException('Folder unggahan tidak tersedia.');
        }

        $nama = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($tmp, $dir . '/' . $nama)) {
            LogHelper::error('move_uploaded_file gagal ke ' . $dir);
            throw new \RuntimeException('Berkas tidak dapat disimpan.');
        }
        return 'uploads/' . $nama;
    }
}
