<?php
declare(strict_types=1);

namespace App\Validators;

use App\Helpers\Validasi;

final class JadwalValidator // Validasi input jadwal pelajaran mingguan (hari, semester, mapel, & jam 24 jam)
{
    public const HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu']; // 6 hari sekolah aktif (juga dipakai ulang oleh PiketValidator)

    /**
     * kelas dan tahun ajaran TIDAK dibaca dari input: selalu dari konteks Guru (server).
     * @return array{semester:?string, id_mapel:?int, hari:?string, jam_mulai:?string, jam_selesai:?string, keterangan?:?string}
     */
    public static function bidang(Validasi $v, bool $baru): array // Validasi field jadwal (kelas & tahun ajaran otomatis dari konteks guru di server)
    {
        $d = [
            'semester'    => $v->enum('semester', 'Semester', ['ganjil', 'genap'], true), // Wajib 'ganjil' atau 'genap'
            'id_mapel'    => $v->bilangan('id_mapel', 'Mata pelajaran', true, 1, 255), // Wajib angka bulat 1-255 (TINYINT UNSIGNED)
            'hari'        => $v->enum('hari', 'Hari', self::HARI, true), // Wajib salah satu dari senin..sabtu
            'jam_mulai'   => self::jam($v, 'jam_mulai', 'Jam mulai'), // Wajib format jam 24 jam, dinormalisasi ke HH:MM:SS
            'jam_selesai' => self::jam($v, 'jam_selesai', 'Jam selesai'), // Wajib format jam 24 jam, dinormalisasi ke HH:MM:SS
        ];
        if ($baru || $v->ada('keterangan')) { // Opsional: keterangan maks 100 karakter
            $d['keterangan'] = $v->string('keterangan', 'Keterangan', false, 100);
        }
        if ($d['jam_mulai'] !== null && $d['jam_selesai'] !== null && $d['jam_selesai'] <= $d['jam_mulai']) { // Pastikan jam selesai > jam mulai (bisa dibanding string karena sudah HH:MM:SS)
            $v->error('jam_selesai', 'Jam selesai harus lebih besar dari jam mulai.');
        }
        return $d;
    }

    /** Terima "7:05" atau "07:05" atau "07:05:00"; kembalikan "07:05:00". */
    private static function jam(Validasi $v, string $k, string $label): ?string // Validasi & normalisasi waktu format 24 jam (00:00 s.d. 23:59:59)
    {
        $s = $v->string($k, $label, true, 8, 4); // Wajib string panjang 4-8 karakter ("7:05" s.d. "07:05:00")
        if ($s === null) {
            return null;
        }
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $s, $m)) { // Regex jam 0-23, menit 00-59, detik 00-59 opsional
            $v->error($k, $label . ' harus berformat HH:MM (24 jam).');
            return null;
        }
        return sprintf('%02d:%s:%s', (int) $m[1], $m[2], $m[3] ?? '00'); // Rapikan jadi "HH:MM:SS" 2 digit jam (sesuai kolom TIME MySQL)
    }
}
