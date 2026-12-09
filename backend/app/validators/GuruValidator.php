<?php
declare(strict_types=1);

namespace App\Validators;

use App\Helpers\Validasi;

final class GuruValidator // Validasi input master data guru (tambah baru maupun ubah parsial)
{
    /**
     * @param bool $baru true = semua kolom disertakan (kosong => null); false = hanya kolom yang dikirim (ubah parsial)
     * @return array<string, mixed> kolom data_guru
     */
    public static function bidang(Validasi $v, bool $baru): array // Validasi 6 kolom profil tabel data_guru
    {
        $d = [];
        if ($baru || $v->ada('nama_guru')) { // Wajib teks 1-100 karakter
            $d['nama_guru'] = $v->string('nama_guru', 'Nama guru', true, 100);
        }
        if ($baru || $v->ada('nip')) { // Opsional: jika diisi wajib 5-20 digit angka murni (bukan huruf/spasi)
            $nip = $v->string('nip', 'NIP', false, 20, 5); // Panjang 5-20 karakter (opsional)
            if ($nip !== null && !ctype_digit($nip)) { // Pastikan semua karakter berupa angka 0-9
                $v->error('nip', 'NIP hanya boleh berisi angka.');
                $nip = null;
            }
            $d['nip'] = $nip;
        }
        if ($baru || $v->ada('jabatan')) { // Opsional: teks maksimal 50 karakter
            $d['jabatan'] = $v->string('jabatan', 'Jabatan', false, 50);
        }
        if ($baru || $v->ada('foto_profil')) { // Opsional: wajib path gambar valid hasil endpoint upload (bukan URL luar)
            $d['foto_profil'] = KontenValidator::gambar($v, 'foto_profil', 'Foto profil', false);
        }
        if ($baru || $v->ada('email')) { // Opsional: format email valid, maks 100 karakter
            $d['email'] = $v->email('email', 'Email', false, 100);
        }
        if ($baru || $v->ada('no_telepon')) { // Opsional: format nomor telepon 5-20 karakter
            $d['no_telepon'] = $v->telepon('no_telepon', 'Nomor telepon', false, 20);
        }
        return $d;
    }
}
