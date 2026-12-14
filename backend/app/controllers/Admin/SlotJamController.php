<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Helpers\ResponseHelper;
use App\Services\SlotJamService;

final class SlotJamController
{
    public function index(Request $req): void
    {
        $hanyaAktif = $req->query('aktif') === '1';
        ResponseHelper::success('OK', (new SlotJamService())->daftar($hanyaAktif));
    }

    public function show(Request $req): void
    {
        ResponseHelper::success('OK', (new SlotJamService())->detail($req->id()));
    }

    public function store(Request $req): void
    {
        ResponseHelper::created('Slot jam pelajaran berhasil ditambahkan.', (new SlotJamService())->buat($req->json()));
    }

    public function update(Request $req): void
    {
        ResponseHelper::success('Slot jam pelajaran diperbarui.', (new SlotJamService())->ubah($req->id(), $req->json()));
    }

    public function destroy(Request $req): void
    {
        (new SlotJamService())->hapus($req->id());
        ResponseHelper::success('Slot jam pelajaran dihapus.');
    }
}
