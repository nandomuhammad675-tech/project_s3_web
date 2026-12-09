<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\RiwayatKelasRepository;

/** Informasi kelas milik Guru yang sedang login. $g = konteks dari GuruMiddleware. */
// Peran service: akses baca (read-only) khusus Guru yang login untuk profil diri, info kelas wali, dan daftar siswa aktifnya.
final class GuruKelasService
{
    public function profil(array $g, string $username): array // Susun profil Guru + status penetapan wali kelas di tahun ajaran aktif
    {
        return [
            'guru' => [ // Biodata Guru diambil dari konteks server $g (bukan input user)
            'id_guru'     => $g['id_guru'],
            'nama_guru'   => $g['nama_guru'],
            'username'    => $username,
            'nip'         => $g['nip'],
            'email'       => $g['email'],
            'no_telepon'  => $g['no_telepon'],
            'foto_profil' => $g['foto_profil'],
        ],
            
            // null = belum ditetapkan sebagai wali kelas (aplikasi menampilkan pesannya)
            'tahun_ajaran' => $g['id_tahun_ajaran'] === null ? null : [
                'id_tahun_ajaran' => $g['id_tahun_ajaran'],
                'nama_tahun'      => $g['nama_tahun'],
                'semester'        => $g['semester'],
            ],
            // null = belum ditetapkan sebagai wali kelas (aplikasi menampilkan pesannya)
            'kelas' => $g['id_kelas'] === null ? null : [
                'id_kelas'      => $g['id_kelas'],
                'nama_kelas'    => $g['nama_kelas'],
                'tingkat_kelas' => $g['tingkat_kelas'],
            ],
        ];
    }

    /** Siswa AKTIF pada kelas Guru di tahun ajaran aktif. */
    public function siswa(array $g): array // Daftar siswa aktif khusus di kelas & tahun ajaran milik Guru ini (terkunci ke $g)
    {
        // Hanya mengambil siswa berstatus aktif pada riwayat kelas milik Guru yang login
        $items = (new RiwayatKelasRepository())->siswaAktifKelas((int) $g['id_kelas'], (int) $g['id_tahun_ajaran']);
        return ['kelas' => $g['nama_kelas'], 'total' => count($items), 'items' => $items];
    }
}
