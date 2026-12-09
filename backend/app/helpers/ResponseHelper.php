<?php
declare(strict_types=1);

namespace App\Helpers;

/** Format respons seragam: {success, message, data} atau {success:false, message[, errors]} (SRS §3.1). */
final class ResponseHelper // Helper pembentuk respons JSON standar API: {success, message, data/errors}
{
    public static function json(int $status, array $payload): void // Kirim HTTP status code, header JSON UTF-8, lalu cetak body JSON
    {
        if (!headers_sent()) { // Pastikan header belum terlanjur terkirim sebelum set status & Content-Type
            http_response_code($status); // Set kode status HTTP (200, 201, 400, 401, 422, 500, dll.)
            header('Content-Type: application/json; charset=utf-8'); // Tandai respons berupa JSON UTF-8
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR); // Cetak JSON rapi (tanpa escape karakter Unicode & tanda "/")
    }

    public static function success(string $message = 'Berhasil.', mixed $data = null, int $status = 200): void // Respons sukses standar (default HTTP 200)
    {
        self::json($status, ['success' => true, 'message' => $message, 'data' => $data]); // Format seragam: success=true, message, data
    }

    public static function created(string $message = 'Data berhasil dibuat.', mixed $data = null): void // Shortcut respons sukses khusus POST data baru (HTTP 201 Created)
    {
        self::success($message, $data, 201);
    }

    public static function error(string $message, int $status, array $errors = []): void // Respons gagal standar (4xx/5xx) dengan rincian error per-field opsional
    {
        $payload = ['success' => false, 'message' => $message]; // Format dasar error: success=false + message
        if ($errors) { // Tambahkan key "errors" hanya jika ada daftar kesalahan validasi per-field
            $payload['errors'] = $errors;
        }
        self::json($status, $payload); // Kirim respons error JSON
    }
}
