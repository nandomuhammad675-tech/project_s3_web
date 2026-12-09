<?php
declare(strict_types=1);

namespace App\Validators;

use App\Helpers\Validasi;

final class TahunAjaranValidator // Validasi nama tahun ajaran format "YYYY/YYYY" (dua tahun berurutan)
{
    /** Format "2026/2027": dua tahun berurutan. */
    public static function nama(Validasi $v, bool $wajib): ?string // Validasi field nama_tahun: tepat 9 karakter & tahun kedua = tahun pertama + 1
    {
        $n = $v->string('nama_tahun', 'Nama tahun ajaran', $wajib, 9, 9); // Panjang persis 9 karakter ("YYYY/YYYY")
        if ($n === null) {
            return null;
        }
        if (!preg_match('/^(\d{4})\/(\d{4})$/', $n, $m) || (int) $m[2] !== (int) $m[1] + 1) { // Cek pola 4 digit/4 digit & tahun kedua tepat +1 (mis. 2026/2027 sah, 2026/2028 ditolak)
            $v->error('nama_tahun', 'Nama tahun ajaran harus berformat 2026/2027 (dua tahun berurutan).');
            return null;
        }
        return $n;
    }
}
