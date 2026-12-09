<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Guru; // Namespace controller khusus role Guru

use App\Core\Request; // Objek request masuk
use App\Helpers\ResponseHelper; // Pengirim balasan JSON seragam
use App\Services\AbsensiService; // Otak aturan bisnis absensi
use App\Validators\AbsensiValidator; // Pemeriksa format tanggal query

final class AbsensiController // Controller tipis: terima request -> panggil Service -> balas JSON (tanpa SQL!)
{
    /** GET /api/guru/absensi?date=YYYY-MM-DD (kosong = hari ini) */
    public function index(Request $req): void // Tampilkan daftar siswa aktif + status absen pada 1 tanggal
    {
        $tanggal = AbsensiValidator::tanggalQuery($req->query('date')); // Validasi ?date= (kosong -> tanggal hari ini)
        ResponseHelper::success('OK', (new AbsensiService())->lihat($req->get('guru'), $tanggal)); // Ambil data via Service lalu balas 200
    }

    public function store(Request $req): void // POST /api/guru/absensi -> simpan absensi batch baru
    {
        ResponseHelper::created('Absensi berhasil disimpan.', (new AbsensiService())->simpan($req->get('guru'), $req->json())); // Panggil Service lalu balas 201 Created
    }

    public function update(Request $req): void // PUT /api/guru/absensi/{id} -> koreksi status 1 catatan absensi
    {
        ResponseHelper::success('Absensi diperbarui.', (new AbsensiService())->koreksi($req->get('guru'), $req->id(), $req->json())); // Panggil Service lalu balas 200
    }
}
