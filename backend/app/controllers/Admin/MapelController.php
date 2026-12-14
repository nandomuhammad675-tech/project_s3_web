<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\MapelService;

final class MapelController
{
    public function index(Request $req): void
    {
        $jp = $req->query('jenis_pengampu');
        if ($jp !== null && $jp !== '' && !in_array($jp, MapelService::PENGAMPU, true)) {
            throw HttpException::badRequest('Parameter jenis_pengampu harus guru_kelas atau guru_mapel.');
        }
        $tingkat = Pagination::angka($req, 'tingkat');
        if ($tingkat !== null && ($tingkat < 1 || $tingkat > 6)) {
            throw HttpException::badRequest('Parameter tingkat harus antara 1 sampai 6.');
        }
        ResponseHelper::success('OK', (new MapelService())->daftar(
            Pagination::dari($req),
            ($jp === null || $jp === '') ? null : (string) $jp,
            $tingkat
        ));
    }

    public function show(Request $req): void
    {
        ResponseHelper::success('OK', (new MapelService())->detail($req->id()));
    }

    public function store(Request $req): void
    {
        ResponseHelper::created('Mata pelajaran berhasil dibuat.', (new MapelService())->buat($req->json()));
    }

    public function update(Request $req): void
    {
        ResponseHelper::success('Mata pelajaran diperbarui.', (new MapelService())->ubah($req->id(), $req->json()));
    }

    public function destroy(Request $req): void
    {
        (new MapelService())->hapus($req->id());
        ResponseHelper::success('Mata pelajaran berhasil dihapus.');
    }
}
