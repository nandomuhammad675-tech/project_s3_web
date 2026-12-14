<?php
declare(strict_types=1);

namespace App\Validators;

use App\Helpers\Validasi;

final class GuruValidator
{
    public const TIPE_GURU = ['guru_kelas', 'guru_mapel', 'kepala_sekolah', 'staf'];

    /**
     * @param bool $baru true = semua kolom disertakan (kosong => null); false = hanya kolom yang dikirim (ubah parsial)
     * @return array<string, mixed> kolom data_guru (+ opsional id_kelas_wali)
     */
    public static function bidang(Validasi $v, bool $baru): array
    {
        $d = [];
        if ($baru || $v->ada('nama_guru')) {
            $d['nama_guru'] = $v->string('nama_guru', 'Nama guru', true, 100);
        }
        if ($baru || $v->ada('nip')) {
            $nip = $v->string('nip', 'NIP', false, 20, 5);
            if ($nip !== null && !ctype_digit($nip)) {
                $v->error('nip', 'NIP hanya boleh berisi angka.');
                $nip = null;
            }
            $d['nip'] = $nip;
        }
        if ($baru) {
            $d['tipe_guru'] = $v->ada('tipe_guru')
                ? $v->enum('tipe_guru', 'Jenis guru', self::TIPE_GURU, true)
                : 'guru_kelas';
        } elseif ($v->ada('tipe_guru')) {
            $d['tipe_guru'] = $v->enum('tipe_guru', 'Jenis guru', self::TIPE_GURU, true);
        }
        if ($baru || $v->ada('id_mapel')) {
            $d['id_mapel'] = $v->bilangan('id_mapel', 'Mata pelajaran', false, 1, 255);
        }
        if ($v->ada('id_kelas_wali')) {
            $d['id_kelas_wali'] = $v->bilangan('id_kelas_wali', 'Kelas wali', false, 1, 65535);
        }
        if ($baru || $v->ada('jabatan')) {
            $d['jabatan'] = $v->string('jabatan', 'Jabatan', false, 80);
        }
        if ($baru || $v->ada('foto_profil')) {
            $d['foto_profil'] = KontenValidator::gambar($v, 'foto_profil', 'Foto profil', false);
        }
        if ($baru || $v->ada('email')) {
            $d['email'] = $v->email('email', 'Email', false, 100);
        }
        if ($baru || $v->ada('no_telepon')) {
            $d['no_telepon'] = $v->telepon('no_telepon', 'Nomor telepon', false, 20);
        }
        return $d;
    }
}
