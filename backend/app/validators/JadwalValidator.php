<?php
declare(strict_types=1);

namespace App\Validators;

use App\Helpers\Validasi;

final class JadwalValidator
{
    public const HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];

    /**
     * Validasi input jadwal pelajaran oleh Admin menggunakan slot jam (JP1..terakhir).
     */
    public static function bidangAdmin(Validasi $v, bool $baru): array
    {
        $d = [
            'id_kelas' => $v->bilangan('id_kelas', 'Kelas', true, 1, 65535),
            'semester' => $v->enum('semester', 'Semester', ['ganjil', 'genap'], true),
            'id_mapel' => $v->bilangan('id_mapel', 'Mata pelajaran', true, 1, 255),
            'id_slot'  => $v->bilangan('id_slot', 'Slot jam pelajaran', true, 1, 255),
            'hari'     => $v->enum('hari', 'Hari', self::HARI, true),
        ];
        if ($v->ada('id_guru')) {
            $d['id_guru'] = $v->bilangan('id_guru', 'Guru pengampu', false, 1, 4294967295);
        }
        if ($baru || $v->ada('keterangan')) {
            $d['keterangan'] = $v->string('keterangan', 'Keterangan', false, 100);
        }
        return $d;
    }

    /** Terima "7:05" atau "07:05" atau "07:05:00"; kembalikan "07:05:00". */
    public static function jam(Validasi $v, string $k, string $label): ?string
    {
        $s = $v->string($k, $label, true, 8, 4);
        if ($s === null) {
            return null;
        }
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $s, $m)) {
            $v->error($k, $label . ' harus berformat HH:MM (24 jam).');
            return null;
        }
        return sprintf('%02d:%s:%s', (int) $m[1], $m[2], $m[3] ?? '00');
    }
}
