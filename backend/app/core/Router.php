<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Core; // Namespace sesuai folder app/core/

final class Router // Class pencocok URL + HTTP Method ke Controller (tidak bisa diwariskan)
{
    /** @var array<int, array{method:string, regex:string, handler:array|callable, middleware:array}> */
    private array $routes = []; // Penyimpan seluruh daftar rute yang didaftarkan dari routes/api_*.php

    public function add(string $method, string $pattern, array|callable $handler, array $middleware = []): void // Daftar 1 rute baru
    {
        // Ubah parameter URL jadi regex: {id} wajib angka (\d+), {nama} lain huruf/angka/_/-
        $regex = '#^' . preg_replace_callback('/\{(\w+)\}/', static function (array $m): string {
            return $m[1] === 'id' ? '(?P<id>\d+)' : '(?P<' . $m[1] . '>[A-Za-z0-9_-]+)';
        }, $pattern) . '$#';

        $this->routes[] = [ // Simpan detail rute ke daftar
            'method'     => strtoupper($method), // HTTP method huruf besar (GET/POST/PUT/DELETE)
            'regex'      => $regex, // Pola regex untuk mencocokkan path URL
            'handler'    => $handler, // [ControllerClass::class, 'namaMethod']
            'middleware' => $middleware, // Daftar satpam (Auth/Guru/WaliMiddleware) sebelum Controller
        ];
    }

    public function get(string $p, array|callable $h, array $mw = []): void    { $this->add('GET', $p, $h, $mw); } // Shortcut rute GET (ambil data)
    public function post(string $p, array|callable $h, array $mw = []): void   { $this->add('POST', $p, $h, $mw); } // Shortcut rute POST (buat data)
    public function put(string $p, array|callable $h, array $mw = []): void    { $this->add('PUT', $p, $h, $mw); } // Shortcut rute PUT (ubah data)
    public function delete(string $p, array|callable $h, array $mw = []): void { $this->add('DELETE', $p, $h, $mw); } // Shortcut rute DELETE (hapus data)

    public function dispatch(Request $req): void // Cari rute yang cocok lalu eksekusi
    {
        $allowed = []; // Catat method apa saja yang sah jika URL cocok tapi method-nya salah

        foreach ($this->routes as $route) { // Cek satu per satu rute terdaftar
            if (!preg_match($route['regex'], $req->path, $m)) { // Kalau URL tidak cocok, lanjut rute berikutnya
                continue;
            }
            if ($route['method'] !== $req->method) { // Kalau URL cocok tapi method beda (mis. DELETE di rute GET)
                $allowed[] = $route['method']; // Simpan method yang diizinkan untuk header Allow
                continue;
            }

            $req->setParams(array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY)); // Simpan parameter URL (mis. {id}) ke $req

            foreach ($route['middleware'] as $mw) { // Jalankan semua middleware satu per satu secara berurutan
                $class = is_array($mw) ? array_shift($mw) : $mw; // Ambil nama class middleware
                $args  = is_array($mw) ? $mw : []; // Ambil argumen opsional (mis. 'admin' atau 'guru')
                (new $class(...$args))->handle($req); // Eksekusi satpam middleware (bisa lempar 401/403)
            }

            $h = $route['handler']; // Ambil handler Controller tujuan
            if (is_array($h) && is_string($h[0])) { // Jika format [NamaController::class, 'method']
                (new $h[0]())->{$h[1]}($req); // Buat instance Controller lalu panggil method-nya
            } else {
                $h($req); // Jika handler berupa fungsi anonim (closure)
            }
            return; // Selesai, hentikan pencarian rute lain
        }

        if ($allowed) { // URL ada tapi HTTP method tidak diizinkan (mis. DELETE /api/guru/disiplin)
            header('Allow: ' . implode(', ', array_unique($allowed))); // Kirim header daftar method yg boleh
            throw HttpException::methodNotAllowed(); // Lempar 405 Method Not Allowed
        }
        throw HttpException::notFound('Endpoint tidak ditemukan.'); // URL tidak terdaftar -> lempar 404
    }
}
