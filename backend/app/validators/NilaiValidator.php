<?php
declare(strict_types=1);

namespace App\Validators;

use App\Helpers\Validasi;

final class NilaiValidator // Pemeriksa format & batas input Nilai
{
    public const JENIS = ['UH', 'ASTS', 'ASAS']; // 3 jenis penilaian yang diizinkan

    /**
     * Body: {"id_siswa":1,"id_mapel":3,"semester":"ganjil","jenis":"UH","nomor_uh":2,"nilai":87}
     * kelas, tahun ajaran, dan Guru TIDAK dibaca dari input (diisi server).
     * @return array{id_siswa:?int, id_mapel:?int, semester:?string, jenis:?string, nomor_uh:?int, nilai:?int}
     */
    public static function bidang(Validasi $v, array $in): array // Validasi semua field saat POST nilai
    {
        $d = [
            'id_siswa' => $v->bilangan('id_siswa', 'Siswa', true, 1, 4294967295), // Wajib angka bulat positif
            'id_mapel' => $v->bilangan('id_mapel', 'Mata pelajaran', true, 1, 255), // Wajib angka id mapel
            'semester' => $v->enum('semester', 'Semester', ['ganjil', 'genap'], true), // Wajib 'ganjil' atau 'genap'
            'jenis'    => $v->enum('jenis', 'Jenis penilaian', self::JENIS, true), // Wajib 'UH', 'ASTS', atau 'ASAS'
            'nomor_uh' => null, // Default null (hanya diisi jika jenis = UH)
            'nilai'    => self::nilai($v), // Validasi rentang nilai 0-100
        ];

        if ($d['jenis'] === 'UH') { // Jika jenis UH -> nomor_uh wajib diisi (1, 2, 3, ...)
            $d['nomor_uh'] = $v->bilangan('nomor_uh', 'Nomor UH', true, 1, 255);
        } elseif ($d['jenis'] !== null && ($in['nomor_uh'] ?? null) !== null && $in['nomor_uh'] !== '') { // ASTS/ASAS tidak boleh pakai nomor_uh
            $v->error('nomor_uh', 'Nomor UH hanya untuk jenis UH; kosongkan untuk ' . $d['jenis'] . '.');
        }
        return $d;
    }

    /** Nilai bulat 0-100 (rentang sekolah; kolom database tinyint, jadi desimal tidak diterima). */
    public static function nilai(Validasi $v): ?int // Tempat live edit batas minimal/maksimal nilai!
    {
        return $v->bilangan('nilai', 'Nilai', true, 0, 100); // Wajib bulat minimal 0, maksimal 100
    }
}
