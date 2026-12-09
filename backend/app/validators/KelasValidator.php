<?php
declare(strict_types=1);

namespace App\Validators;

use App\Helpers\Validasi;

final class KelasValidator // Validasi input master data kelas (tingkat 1-6 SD, nama kelas, tahun ajaran, & wali kelas)
{
    /** @return array<string, mixed> kunci yang dikirim saja (ubah) atau semua (baru) */
    public static function bidang(Validasi $v, bool $baru): array // Validasi field POST ($baru=true) atau ubah parsial ($baru=false)
    {
        $d = [];
        if ($baru || $v->ada('id_tahun_ajaran')) { // Wajib ID tahun ajaran 1..65535 (SMALLINT UNSIGNED)
            $d['id_tahun_ajaran'] = $v->bilangan('id_tahun_ajaran', 'Tahun ajaran', true, 1, 65535);
        }
        if ($baru || $v->ada('tingkat_kelas')) { // Wajib tingkat kelas SD: 1 sampai 6 (ubah di sini jika jenjang berbeda)
            $d['tingkat_kelas'] = $v->bilangan('tingkat_kelas', 'Tingkat kelas', true, 1, 6);
        }
        if ($baru || $v->ada('nama_kelas')) { // Wajib teks nama rombel, mis. "1A" atau "VI-B" (maks 10 karakter)
            $d['nama_kelas'] = $v->string('nama_kelas', 'Nama kelas', true, 10);
        }
        if ($baru || $v->ada('id_guru_wali')) { // Opsional ID guru wali (1..INT UNSIGNED); kirim null untuk melepas wali kelas
            // null / kosong = tidak ada wali (melepas penetapan wali)
            $d['id_guru_wali'] = $v->bilangan('id_guru_wali', 'Guru wali', false, 1, 4294967295);
        }
        return $d;
    }
}
