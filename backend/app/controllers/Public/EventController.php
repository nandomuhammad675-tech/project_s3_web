<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Public; // Namespace controller API publik website sekolah (tanpa login)

use App\Core\HttpException; // Exception HTTP untuk menolak query kategori tidak valid (400)
use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\Pagination; // Helper parsing ?page= dan ?per_page= (default 20, maks 100)
use App\Helpers\ResponseHelper; // Pengirim balasan JSON standar API
use App\Services\EventService; // Service pembaca daftar event sekolah berstatus tampil
use App\Validators\KontenValidator; // Berisi konstanta daftar putih kategori event valid

final class EventController // Controller publik daftar berita/event sekolah (read-only)
{
    /** GET /api/public/event?kategori=&page=&per_page= : event berstatus tampil + galeri terkait. */
    public function index(Request $req): void // GET /api/public/event -> tampilkan event publik dengan filter opsional ?kategori= & pagination
    {
        $kategori = $req->query('kategori'); // Ambil filter opsional ?kategori= dari query string
        if ($kategori !== null && $kategori !== '' && !in_array($kategori, KontenValidator::KATEGORI_EVENT, true)) { // Validasi kategori terhadap daftar putih
            throw HttpException::badRequest('Parameter kategori harus salah satu dari: ' . implode(', ', KontenValidator::KATEGORI_EVENT) . '.');
        }
        ResponseHelper::success('OK', (new EventService())->publik( // Panggil EventService::publik() dengan kategori & pagination, lalu balas 200 OK
            ($kategori === null || $kategori === '') ? null : (string) $kategori,
            Pagination::dari($req, 20, 100)
        ));
    }
}
