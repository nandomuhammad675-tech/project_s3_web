<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Guru; // Namespace controller khusus role Guru (wali kelas)

use App\Core\HttpException; // Exception HTTP untuk menolak query tidak valid (400 Bad Request)
use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\Pagination; // Helper ekstraksi parameter pagination (?page=, ?per_page=)
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\JadwalService; // Service CRUD jadwal pelajaran kelas
use App\Validators\JadwalValidator; // Berisi konstanta daftar hari valid (senin..sabtu)

final class JadwalController // Controller CRUD jadwal pelajaran kelas sendiri
{
    /** GET /api/guru/jadwal?semester=ganjil|genap&hari=senin..sabtu (opsional) */
    public function index(Request $req): void // GET /api/guru/jadwal -> daftar jadwal pelajaran kelas guru dengan filter opsional
    {
        $semester = $req->query('semester'); // Ambil filter opsional ?semester= dari query string
        $hari     = $req->query('hari'); // Ambil filter opsional ?hari= dari query string
        if ($semester !== null && $semester !== '' && !in_array($semester, ['ganjil', 'genap'], true)) { // Validasi nilai semester
            throw HttpException::badRequest('Parameter semester harus ganjil atau genap.');
        }
        if ($hari !== null && $hari !== '' && !in_array($hari, JadwalValidator::HARI, true)) { // Validasi nilai hari terhadap daftar putih
            throw HttpException::badRequest('Parameter hari harus salah satu dari: ' . implode(', ', JadwalValidator::HARI) . '.');
        }

        $hasil = (new JadwalService())->daftar( // Ambil daftar jadwal kelas milik $req->get('guru') via JadwalService
            $req->get('guru'),
            ($semester === null || $semester === '') ? null : (string) $semester,
            ($hari === null || $hari === '') ? null : (string) $hari,
            Pagination::dari($req, 100)
        );
        ResponseHelper::success('OK', $hasil); // Balas 200 OK berisi daftar jadwal
    }

    public function show(Request $req): void // GET /api/guru/jadwal/{id} -> detail 1 entri jadwal pelajaran
    {
        ResponseHelper::success('OK', (new JadwalService())->detail($req->get('guru'), $req->id())); // Ambil id dari path ($req->id()), panggil JadwalService::detail(), balas 200 OK
    }

    public function store(Request $req): void // POST /api/guru/jadwal -> tambah jadwal pelajaran baru di kelas sendiri
    {
        ResponseHelper::created('Jadwal berhasil dibuat.', (new JadwalService())->buat($req->get('guru'), $req->json())); // Kirim konteks guru & body $req->json() ke JadwalService::buat(), balas 201 Created
    }

    public function update(Request $req): void // PUT /api/guru/jadwal/{id} -> ubah jadwal pelajaran yang ada
    {
        ResponseHelper::success('Jadwal diperbarui.', (new JadwalService())->ubah($req->get('guru'), $req->id(), $req->json())); // Kirim guru, $req->id(), & $req->json() ke JadwalService::ubah(), balas 200 OK
    }

    public function destroy(Request $req): void // DELETE /api/guru/jadwal/{id} -> hapus 1 jadwal pelajaran
    {
        (new JadwalService())->hapus($req->get('guru'), $req->id()); // Hapus entri jadwal via JadwalService::hapus()
        ResponseHelper::success('Jadwal berhasil dihapus.'); // Balas 200 OK tanpa payload data
    }
}
