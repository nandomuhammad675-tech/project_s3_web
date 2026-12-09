<?php
declare(strict_types=1);

namespace App\Validators;

use App\Core\HttpException;

final class AuthValidator // Validasi input autentikasi (login & ganti password sendiri)
{
    /** Field wajib berupa string tidak kosong, bila tidak 400. */
    public static function wajibString(array $body, string $key, string $label): string // Cek field wajib ada & bukan spasi kosong (gagal => lempar HTTP 400)
    {
        $v = $body[$key] ?? null; // Ambil nilai mentah dari body JSON (TIDAK di-trim saat dikembalikan)
        if (!is_string($v) || trim($v) === '') { // Wajib string & punya minimal 1 karakter non-spasi
            throw HttpException::badRequest($label . ' wajib diisi.', [$key => $label . ' wajib diisi.']);
        }
        return $v;
    }

    /**
     * Kebijakan password: minimal 8 karakter (usulan URS 6.2, masih terbuka),
     * maksimal 72 byte (batas bcrypt), dan tidak sama dengan password lama.
     */
    public static function passwordBaru(string $lama, string $baru): void // Validasi password baru saat ganti password; gagal => lempar HTTP 422
    {
        $err = [];
        if (mb_strlen($baru) < 8) { // Minimal 8 karakter (tempat live edit aturan panjang password baru)
            $err['password_baru'] = 'Password baru minimal 8 karakter.';
        } elseif (strlen($baru) > 72) { // Maksimal 72 byte sesuai batas algoritma hash bcrypt
            $err['password_baru'] = 'Password baru maksimal 72 byte.';
        } elseif ($baru === $lama) { // Tolak jika password baru sama persis dengan password lama
            $err['password_baru'] = 'Password baru tidak boleh sama dengan password lama.';
        }
        if ($err) { // Lempar 422 Unprocessable Entity dengan rincian error field "password_baru"
            throw HttpException::unprocessable('Validasi gagal.', $err);
        }
    }
}
