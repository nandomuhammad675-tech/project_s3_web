<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Guru; // Namespace controller khusus role Guru (wali kelas)

use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\DasborAbsensiService; // Service pengecek status absensi harian kelas
use App\Validators\AbsensiValidator; // Validator format query ?date=YYYY-MM-DD

final class DasborController // Controller ringkasan dasbor untuk Guru
{
    /** GET /api/guru/dasbor/absensi?date= : status absensi kelas sendiri (sudah/belum/libur). */
    public function absensi(Request $req): void // GET /api/guru/dasbor/absensi -> cek apakah kelas guru sudah diabsen pada tanggal target
    {
        $tanggal = AbsensiValidator::tanggalQuery($req->query('date')); // Ambil & validasi query ?date= (kosong = hari ini)
        ResponseHelper::success('OK', (new DasborAbsensiService())->untukGuru($req->get('guru'), $tanggal)); // Ambil status via DasborAbsensiService pakai konteks $req->get('guru'), lalu balas 200 OK
    }
}
