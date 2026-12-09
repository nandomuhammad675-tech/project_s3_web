<?php
declare(strict_types=1);

namespace App\Validators;

use App\Helpers\Validasi;

final class AkunValidator // Validasi kredensial akun (username & password) saat Admin buat/ubah akun
{
    public static function username(Validasi $v): ?string // Validasi username: wajib 3-50 karakter, hanya huruf/angka/titik/underscore/strip
    {
        $u = $v->string('username', 'Username', true, 50, 3); // Wajib diisi, panjang min 3 & maks 50 karakter
        if ($u !== null && !preg_match('/^[A-Za-z0-9._-]+$/', $u)) { // Tolak spasi atau simbol selain . _ -
            $v->error('username', 'Username hanya boleh berisi huruf, angka, titik, garis bawah, dan strip.');
            return null;
        }
        return $u;
    }

    /** Kebijakan password: 8 karakter (usulan URS 6.2) sampai 72 byte (batas bcrypt). */
    public static function password(Validasi $v, string $key): ?string // Validasi password (ubah batas min 8 di sini jika live edit kebijakan password)
    {
        $p = $v->rahasia($key, 'Password'); // Baca mentah tanpa trim (wajib diisi)
        if ($p === null) {
            return null;
        }
        if (mb_strlen($p) < 8) { // Minimal 8 karakter (pakai mb_strlen untuk hitung karakter UTF-8)
            $v->error($key, 'Password minimal 8 karakter.');
            return null;
        }
        if (strlen($p) > 72) { // Maksimal 72 byte (pakai strlen karena bcrypt memotong input > 72 byte)
            $v->error($key, 'Password maksimal 72 byte.');
            return null;
        }
        return $p;
    }
}
