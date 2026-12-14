<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Helpers\Pagination;
use App\Helpers\ResponseHelper;
use App\Services\JadwalService;
use App\Validators\JadwalValidator;

final class JadwalController
{
    /** GET /api/admin/jadwal?id_tahun_ajaran=&id_kelas=&semester=&hari=&id_guru= */
    public function index(Request $req): void
    {
        $semester = $req->query('semester');
        $hari     = $req->query('hari');
        if ($semester !== null && $semester !== '' && !in_array($semester, ['ganjil', 'genap'], true)) {
            throw HttpException::badRequest('Parameter semester harus ganjil atau genap.');
        }
        if ($hari !== null && $hari !== '' && !in_array($hari, JadwalValidator::HARI, true)) {
            throw HttpException::badRequest('Parameter hari harus salah satu dari: ' . implode(', ', JadwalValidator::HARI) . '.');
        }
        $filter = [
            'id_tahun_ajaran' => Pagination::angka($req, 'id_tahun_ajaran'),
            'id_kelas'        => Pagination::angka($req, 'id_kelas'),
            'id_guru'         => Pagination::angka($req, 'id_guru'),
            'semester'        => ($semester === null || $semester === '') ? null : (string) $semester,
            'hari'            => ($hari === null || $hari === '') ? null : (string) $hari,
        ];
        ResponseHelper::success('OK', (new JadwalService())->daftarAdmin($filter, Pagination::dari($req, 200, 500)));
    }

    public function show(Request $req): void
    {
        ResponseHelper::success('OK', (new JadwalService())->detailAdmin($req->id()));
    }

    public function store(Request $req): void
    {
        ResponseHelper::created('Jadwal pelajaran berhasil ditambahkan.', (new JadwalService())->buatAdmin($req->json()));
    }

    public function update(Request $req): void
    {
        ResponseHelper::success('Jadwal pelajaran diperbarui.', (new JadwalService())->ubahAdmin($req->id(), $req->json()));
    }

    public function destroy(Request $req): void
    {
        (new JadwalService())->hapusAdmin($req->id());
        ResponseHelper::success('Jadwal pelajaran berhasil dihapus.');
    }

    /** PUT /api/admin/jadwal/sel : simpan / kosongkan 1 sel pada grid jadwal kelas. */
    public function simpanSel(Request $req): void
    {
        ResponseHelper::success('Jadwal berhasil disimpan.', (new JadwalService())->simpanSelAdmin($req->json()));
    }
}
