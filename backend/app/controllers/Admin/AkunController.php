<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\AkunService;

// Controller Admin untuk mengelola akun internal (daftar, buat admin, ubah status aktif, reset password; tanpa DELETE)
final class AkunController
{
    public function index(Request $req): void // GET /api/admin/akun (daftar semua akun internal dengan paginasi)
    {
        ResponseHelper::success('OK', (new AkunService())->daftar(Pagination::dari($req))); // Panggil AkunService::daftar() pakai paginasi query $req & balas 200 OK
    }

    public function store(Request $req): void // POST /api/admin/akun (buat akun Admin baru)
    {
        ResponseHelper::created('Akun Admin berhasil dibuat.', (new AkunService())->buat($req->json())); // Kirim body $req->json() ke AkunService::buat() & balas 201 Created
    }

    public function ubahStatus(Request $req): void // PUT /api/admin/akun/{id}/status (aktifkan/nonaktifkan akun)
    {
        $pemanggil = (int) $req->get('auth')['id_user']; // Ambil ID user admin yang sedang login dari konteks auth middleware
        ResponseHelper::success('Status akun diperbarui.', (new AkunService())->ubahStatus($pemanggil, $req->id(), $req->json())); // Ubah status akun target ($req->id()) pakai body $req->json() via AkunService & balas 200 OK
    }

    public function resetPassword(Request $req): void // PUT /api/admin/akun/{id}/password (reset password akun & hanguskan token lama)
    {
        $pemanggil = (int) $req->get('auth')['id_user']; // Ambil ID user admin yang sedang login dari $req->get('auth')
        (new AkunService())->resetPassword($pemanggil, $req->id(), $req->json()); // Panggil AkunService::resetPassword() untuk akun target ($req->id()) dengan password baru dari $req->json()
        ResponseHelper::success('Password akun berhasil diganti. Token lama akun tersebut tidak berlaku lagi.'); // Balas 200 OK tanpa payload data
    }
}
