<?php
declare(strict_types=1);

namespace App\Validators;

use App\Core\HttpException;
use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\Validasi;

/** Validasi parameter query untuk baca data akademik Admin dan laporan. Salah format => 400. */
final class AkademikValidator // Validasi parameter query string (GET) untuk filter data akademik & ekspor laporan (error => HTTP 400)
{
    public const SEMESTER = ['ganjil', 'genap']; // Pilihan semester yang sah

    /** Filter baca akademik Admin. @param string $jenis absensi|nilai|disiplin */
    public static function filter(Request $req, string $jenis): array // Kumpulkan filter opsional sesuai jenis data (absensi/nilai/disiplin)
    {
        $f = [ // Filter dasar yang dipakai semua jenis (semua opsional; bila dikirim wajib angka)
            'id_tahun_ajaran' => Pagination::angka($req, 'id_tahun_ajaran'),
            'id_kelas'        => Pagination::angka($req, 'id_kelas'),
            'id_siswa'        => Pagination::angka($req, 'id_siswa'),
        ];
        if ($jenis !== 'disiplin') { // Absensi & nilai mendukung filter ?semester=ganjil|genap
            $f['semester'] = self::pilihan($req, 'semester', self::SEMESTER);
        }
        if ($jenis === 'absensi') { // Khusus absensi: filter ?status=hadir|sakit|izin|alpa
            $f['status'] = self::pilihan($req, 'status', ['hadir', 'sakit', 'izin', 'alpa']);
        }
        if ($jenis === 'nilai') { // Khusus nilai: filter ?id_mapel=<angka> dan ?jenis=UH|ASTS|ASAS
            $f['id_mapel'] = Pagination::angka($req, 'id_mapel');
            $f['jenis']    = self::pilihan($req, 'jenis', ['UH', 'ASTS', 'ASAS']);
        }
        if ($jenis !== 'nilai') { // Absensi & disiplin mendukung rentang tanggal ?dari=YYYY-MM-DD&sampai=YYYY-MM-DD
            $f['dari']   = self::tanggal($req, 'dari');
            $f['sampai'] = self::tanggal($req, 'sampai');
            if ($f['dari'] !== null && $f['sampai'] !== null && $f['dari'] > $f['sampai']) { // Tolak 400 jika tanggal awal > tanggal akhir
                throw HttpException::badRequest('Parameter dari tidak boleh setelah sampai.');
            }
        }
        return $f;
    }

    /**
     * Parameter laporan: semester dan tahun_ajaran (id) wajib; kelas opsional (hanya berlaku untuk Admin);
     * jenis (khusus Excel): absensi | nilai | semua (default).
     * @return array{semester:string, id_tahun_ajaran:int, id_kelas:?int, jenis:string}
     */
    public static function laporan(Request $req): array // Validasi parameter query untuk endpoint laporan PDF/Excel
    {
        $semester = self::pilihan($req, 'semester', self::SEMESTER); // Wajib ganjil atau genap
        $tahun    = Pagination::angka($req, 'tahun_ajaran'); // Wajib angka ID tahun ajaran
        if ($semester === null || $tahun === null) { // Jika salah satu tidak dikirim => tolak 400 Bad Request
            throw HttpException::badRequest('Parameter semester (ganjil/genap) dan tahun_ajaran (id tahun ajaran) wajib diisi.');
        }
        return [
            'semester'        => $semester,
            'id_tahun_ajaran' => $tahun,
            'id_kelas'        => Pagination::angka($req, 'kelas'), // Opsional filter kelas (khusus Admin)
            'id_siswa'        => Pagination::angka($req, 'siswa'), // Opsional filter siswa tertentu
            'id_mapel'        => Pagination::angka($req, 'mapel'), // Opsional filter mapel tertentu
            'jenis'           => self::pilihan($req, 'jenis', ['absensi', 'nilai', 'semua']) ?? 'semua', // Default "semua" jika ?jenis tidak dikirim
        ];
    }

    private static function pilihan(Request $req, string $nama, array $boleh): ?string // Validasi query enum opsional; di luar $boleh => HTTP 400
    {
        $v = $req->query($nama);
        if ($v === null || $v === '') { // Tidak dikirim => null
            return null;
        }
        if (!is_string($v) || !in_array($v, $boleh, true)) { // Harus cocok persis dengan salah satu nilai di $boleh
            throw HttpException::badRequest('Parameter ' . $nama . ' harus salah satu dari: ' . implode(', ', $boleh) . '.');
        }
        return $v;
    }

    private static function tanggal(Request $req, string $nama): ?string // Validasi query tanggal opsional format YYYY-MM-DD; salah => HTTP 400
    {
        $v = $req->query($nama);
        if ($v === null || $v === '') { // Tidak dikirim => null
            return null;
        }
        if (!is_string($v) || !Validasi::adalahTanggal($v)) { // Cek format YYYY-MM-DD & tanggal kalender valid
            throw HttpException::badRequest('Parameter ' . $nama . ' harus berformat YYYY-MM-DD.');
        }
        return $v;
    }
}
