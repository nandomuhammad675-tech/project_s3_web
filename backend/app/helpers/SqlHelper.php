<?php
declare(strict_types=1);

namespace App\Helpers;

use PDO;

final class SqlHelper // Helper query UPDATE parsial yang aman dari SQL Injection lewat whitelist nama kolom
{
    /**
     * UPDATE parsial: hanya kolom di $changes. Nama kolom WAJIB ada di daftar putih $kolomBoleh
     * (nama kolom tidak bisa di-bind, jadi tidak boleh pernah berasal dari input pengguna).
     * Nilai tetap lewat prepared statement.
     */
    public static function update(PDO $db, string $tabel, string $pk, int $id, array $changes, array $kolomBoleh): void // Eksekusi UPDATE hanya untuk kolom yang dikirim di $changes
    {
        $set  = []; // Daftar potongan "kolom = ?" untuk klausa SET
        $vals = []; // Daftar nilai yang akan di-bind ke prepared statement
        foreach ($changes as $k => $v) { // Periksa tiap pasangan kolom => nilai baru
            if (!in_array($k, $kolomBoleh, true)) { // INTI KEAMANAN: tolak nama kolom di luar whitelist $kolomBoleh
                throw new \InvalidArgumentException('Kolom tidak diizinkan: ' . $k);
            }
            $set[]  = '`' . $k . '` = ?'; // Bungkus nama kolom dengan backtick & gunakan placeholder "?"
            $vals[] = $v; // Simpan nilai untuk binding PDO (anti SQL Injection)
        }
        if (!$set) { // Jika tidak ada kolom yang berubah, hentikan tanpa menjalankan query
            return;
        }
        $vals[] = $id; // Tambahkan ID primary key di akhir untuk klausa WHERE
        $db->prepare('UPDATE `' . $tabel . '` SET ' . implode(', ', $set) . ' WHERE `' . $pk . '` = ?')->execute($vals); // Jalankan prepared statement UPDATE
    }
}
