<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Controllers\Public; // Namespace controller API publik (tanpa login)

use App\Core\HttpException; // Exception HTTP untuk mengembalikan 404 bila path/gambar tidak ada
use App\Core\Request; // Objek request HTTP masuk
use App\Helpers\FileHelper; // Berisi pola regex aman (POLA_PATH) untuk mencegah path traversal
use App\Repositories\MediaRepository; // Repository pembaca BLOB gambar & MIME type dari database

/** GET /api/media?path=assets/img/event/nama-event-1.jpg : gambar dari database (publik; cadangan bila berkas website tidak ada). */
final class MediaController // Controller penyaji file gambar biner dari database (bukan respon JSON)
{
    public function show(Request $req): void // GET /api/media?path=... -> kirim biner gambar dengan header HTTP caching & ETag
    {
        $path = is_string($_GET['path'] ?? null) ? (string) $_GET['path'] : ''; // Ambil parameter query ?path= dari $_GET
        if (!preg_match(FileHelper::POLA_PATH, $path)) { // Validasi path agar cocok whitelist pola aset (cegah directory traversal)
            throw HttpException::notFound('Gambar tidak ditemukan.');
        }
        $m = (new MediaRepository())->baca($path); // Baca data biner gambar, mime, & ukuran dari DB lewat MediaRepository
        if ($m === null) { // Jika tidak tersimpan di DB, balas 404 Not Found
            throw HttpException::notFound('Gambar tidak ditemukan.');
        }
        $etag = '"' . md5($path . $m['ukuran'] . md5($m['data'])) . '"'; // Hitung fingerprint ETag unik untuk validasi cache browser
        header('Content-Type: ' . $m['mime']); // Kirim tipe konten gambar (mis. image/jpeg, image/png, image/webp)
        header('Content-Length: ' . $m['ukuran']); // Informasikan ukuran file biner dalam byte
        header('X-Content-Type-Options: nosniff'); // Cegah browser menebak tipe konten selain header Content-Type
        header('Cache-Control: public, max-age=86400, must-revalidate'); // Izinkan caching publik selama 1 hari (86400 detik)
        header('ETag: ' . $etag); // Lampirkan ETag agar browser bisa kirim If-None-Match di request berikutnya
        if ((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { // Jika cache browser masih identik, balas 304 tanpa mengirim ulang biner
            http_response_code(304);
            return;
        }
        echo $m['data']; // Keluarkan payload biner gambar langsung ke HTTP response body
    }
}
