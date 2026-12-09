<?php
declare(strict_types=1);

namespace App\Validators;

use App\Helpers\Validasi;

final class SiswaValidator // Validasi input master data siswa (nama, NISN 10 digit, nama wali, & no HP wali)
{
    /** @return array<string, mixed> kolom data_siswa (tanpa status; status diatur terpisah) */
    public static function bidang(Validasi $v, bool $baru): array // Validasi field tabel data_siswa (tambah baru atau ubah parsial)
    {
        $d = [];
        if ($baru || $v->ada('nama_siswa')) { // Wajib teks 1-100 karakter
            $d['nama_siswa'] = $v->string('nama_siswa', 'Nama siswa', true, 100);
        }
        if ($baru || $v->ada('nisn_resmi')) { // Wajib persis 10 digit angka (tempat live edit jika aturan NISN diubah)
            $nisn = $v->string('nisn_resmi', 'NISN', true, 10, 10); // Panjang tepat 10 karakter (min 10, maks 10)
            if ($nisn !== null && !ctype_digit($nisn)) { // Pastikan seluruh 10 karakter berupa digit 0-9
                $v->error('nisn_resmi', 'NISN harus berupa 10 digit angka.');
                $nisn = null;
            }
            $d['nisn_resmi'] = $nisn;
        }
        if ($baru || $v->ada('nama_wali')) { // Opsional nama orang tua/wali maks 100 karakter
            $d['nama_wali'] = $v->string('nama_wali', 'Nama wali', false, 100);
        }
        if ($baru || $v->ada('no_hp_wali')) { // Opsional nomor HP wali format telepon 5-15 karakter
            $d['no_hp_wali'] = $v->telepon('no_hp_wali', 'Nomor HP wali', false, 15);
        }
        return $d;
    }
}
