<?php
declare(strict_types=1);

namespace App\Core;

use App\Repositories\PengaturanSistemRepository;

/**
 * Mode pemeliharaan aplikasi internal (PWA Guru + mobile Guru/Wali).
 * Flag: pengaturan_sistem.aplikasi_maintenance = '1'. Admin SELALU dikecualikan
 * agar dapat mematikan mode ini. Website publik memakai flag terpisah (website_maintenance).
 */
final class AplikasiMaintenance
{
    public const PESAN_BAWAAN = 'Aplikasi sedang dalam pemeliharaan. Silakan coba beberapa saat lagi.';

    /** Lempar 503 bila mode pemeliharaan aktif. Dipanggil untuk role guru dan Wali. */
    public static function pastikanTersedia(): void
    {
        $baris = (new PengaturanSistemRepository())->untukKunci(['aplikasi_maintenance', 'aplikasi_maintenance_pesan']);
        $aktif = ($baris['aplikasi_maintenance']['nilai'] ?? '0') === '1';
        if (!$aktif) {
            return;
        }
        $pesan = trim((string) ($baris['aplikasi_maintenance_pesan']['nilai'] ?? ''));
        throw HttpException::serviceUnavailable($pesan !== '' ? $pesan : self::PESAN_BAWAAN);
    }
}
