<?php
declare(strict_types=1);

namespace App\Validators;

use App\Helpers\Validasi;

final class DisiplinValidator // Validasi input catatan kedisiplinan / pelanggaran siswa
{
    /**
     * Catatan minimal: jenis pelanggaran, tanggal, catatan (FR-DIS-02). Tanpa tingkat pelanggaran / tindak lanjut.
     * @param bool $baru true = semua wajib dan id_siswa ikut; false = ubah parsial (id_siswa tidak boleh diubah)
     */
    public static function bidang(Validasi $v, bool $baru): array // Validasi field POST ($baru=true) atau PATCH/PUT parsial ($baru=false)
    {
        $d = [];
        if ($baru) { // id_siswa hanya boleh diisi saat buat baru (1..INT UNSIGNED); tidak bisa diganti saat edit
            $d['id_siswa'] = $v->bilangan('id_siswa', 'Siswa', true, 1, 4294967295);
        }
        if ($baru || $v->ada('tanggal')) { // Wajib format YYYY-MM-DD (saat edit, dicek hanya jika dikirim)
            $d['tanggal'] = $v->tanggal('tanggal', 'Tanggal', true);
        }
        if ($baru || $v->ada('jenis_pelanggaran')) { // Wajib teks 1-100 karakter
            $d['jenis_pelanggaran'] = $v->string('jenis_pelanggaran', 'Jenis pelanggaran', true, 100);
        }
        if ($baru || $v->ada('catatan')) { // Wajib teks detail pelanggaran 1-2000 karakter
            $d['catatan'] = $v->string('catatan', 'Catatan', true, 2000);
        }
        return $d;
    }
}
