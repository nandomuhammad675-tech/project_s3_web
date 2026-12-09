<?php
declare(strict_types=1);

namespace App\Validators;

use App\Core\HttpException;

/** Validasi unggahan gambar (multipart, field "file"). Jenis ditentukan dari ISI berkas, bukan nama/ekstensi dari klien. */
final class UploadValidator // Validasi keamanan unggahan gambar (anti file palsu .php -> .jpg!)
{
    public const MAKS_BYTE = 2 * 1024 * 1024;   // Batas maksimal ukuran file: 2 MB (ubah di sini untuk live edit batas upload!)

    private const TIPE = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp']; // Daftar putih format gambar asli

    /** @return array{tmp:string, ext:string} */
    public static function periksa(?array $f): array // Validasi field $_FILES['file']
    {
        if ($f === null || !isset($f['tmp_name'], $f['error']) || is_array($f['error'])) { // Wajib kirim 1 file pada field "file"
            throw HttpException::unprocessable('Kirim berkas gambar pada field "file" (multipart/form-data).', ['file' => 'Berkas wajib dikirim.']);
        }

        if ($f['error'] !== UPLOAD_ERR_OK) { // Cek kode error upload bawaan PHP
            $pesan = in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'Ukuran gambar maksimal 2 MB.'
                : 'Unggahan gagal. Coba lagi.';
            throw HttpException::unprocessable($pesan, ['file' => $pesan]);
        }
        if (!is_uploaded_file($f['tmp_name'])) { // Pastikan file benar-benar berasal dari HTTP POST upload
            throw HttpException::badRequest('Berkas tidak valid.');
        }
        if ((int) $f['size'] > self::MAKS_BYTE) { // Cek ukuran file tidak melewati MAKS_BYTE (2 MB)
            throw HttpException::unprocessable('Ukuran gambar maksimal 2 MB.', ['file' => 'Ukuran gambar maksimal 2 MB.']);
        }

        $info = @getimagesize($f['tmp_name']); // INTI KEAMANAN: baca header/isi asli gambar (bukan percaya nama ekstensi!)
        $ext  = $info === false ? null : (self::TIPE[$info[2]] ?? null); // Ambil ekstensi sah hanya jika JPG/PNG/WEBP asli
        if ($ext === null) { // Jika bukan gambar asli (mis. file .php yang di-rename jadi .jpg) -> tolak 422!
            throw HttpException::unprocessable('Berkas harus berupa gambar JPG, PNG, atau WEBP.', ['file' => 'Format gambar tidak didukung.']);
        }
        return ['tmp' => (string) $f['tmp_name'], 'ext' => $ext]; // Kembalikan path file sementara & ekstensi asli
    }
}
