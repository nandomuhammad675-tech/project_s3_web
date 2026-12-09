<?php
declare(strict_types=1);

namespace App\Validators;

use App\Helpers\Validasi;

final class PiketValidator // Validasi input jadwal piket kelas (hari, keterangan, & daftar ID siswa petugas)
{
    /**
     * @param bool $baru true = hari wajib; false = ubah parsial (hanya kunci yang dikirim)
     * @return array<string, mixed> kunci: hari, keterangan, id_siswa (daftar id atau tidak ada)
     */
    public static function bidang(Validasi $v, bool $baru): array // Validasi field POST ($baru=true) atau ubah parsial ($baru=false)
    {
        $d = [];
        if ($baru || $v->ada('hari')) { // Wajib salah satu hari sekolah (senin..sabtu dari JadwalValidator::HARI)
            $d['hari'] = $v->enum('hari', 'Hari', JadwalValidator::HARI, true);
        }
        if ($baru || $v->ada('keterangan')) { // Opsional catatan piket maks 100 karakter
            $d['keterangan'] = $v->string('keterangan', 'Keterangan', false, 100);
        }
        $siswa = $v->daftarId('id_siswa', 'Siswa piket'); // Array daftar ID siswa positif (otomatis hapus duplikat; tidak dikirim => null)
        if ($siswa !== null) { // Hanya masukkan jika key id_siswa benar-benar dikirim klien (boleh [] untuk mengosongkan)
            $d['id_siswa'] = $siswa;
        }
        return $d;
    }
}
