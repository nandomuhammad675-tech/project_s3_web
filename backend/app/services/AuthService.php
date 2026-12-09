<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\HttpException;
use App\Helpers\JwtHelper;
use App\Helpers\RateLimiter;
use App\Models\AkunPengguna;
use App\Repositories\AkunPenggunaRepository;
use App\Repositories\DataSiswaRepository;
use App\Validators\AuthValidator;

final class AuthService
{
    public const PESAN_LOGIN_GAGAL = 'Username atau password salah.';
    /** Pesan SAMA untuk semua penyebab gagal Wali (FR-AUTH-08): tidak membocorkan apakah NISN terdaftar. */
    public const PESAN_WALI_GAGAL  = 'NISN tidak valid atau tidak dapat digunakan.';

    private static ?string $dummyHash = null;

    private AkunPenggunaRepository $akunRepo;
    private DataSiswaRepository $siswaRepo;

    public function __construct(?AkunPenggunaRepository $akunRepo = null, ?DataSiswaRepository $siswaRepo = null)
    {
        $this->akunRepo  = $akunRepo ?? new AkunPenggunaRepository();
        $this->siswaRepo = $siswaRepo ?? new DataSiswaRepository();
    }

    // ------------------------------------------------------------ Admin / Guru

    public function login(string $username, string $password, string $ip): array // Proses login Admin & Guru
    {
        $cfg = Config::get('auth.rate_limit_login'); // Ambil aturan batas gagal login (anti brute-force)
        $kUser = strlen($username) <= 50 ? 'login:user:' . mb_strtolower($username) : null; // Kunci hitung gagal per username
        $kIp   = 'login:ip:' . $ip; // Kunci hitung gagal per alamat IP

        if (($kUser !== null && RateLimiter::count($kUser, $cfg['window']) >= $cfg['max']) // Jika username atau IP melewati batas percobaan
            || RateLimiter::count($kIp, $cfg['window']) >= $cfg['max_ip']) {
            throw HttpException::tooManyRequests(); // Blokir 429 Too Many Requests
        }

        $akun = $this->akunRepo->cariByUsernameAtauNip($username); // Cari akun berdasarkan username atau NIP guru
        // Verifikasi selalu dijalankan (hash dummy bila akun tidak ada) agar waktu respons tidak membocorkan username (anti timing attack)
        $cocok = password_verify($password, $akun?->kataSandiHash ?? self::dummyHash()); // Cek kecocokan password bcrypt

        if ($akun === null || !$cocok || !$akun->aktif()) { // Gagal jika akun tak ada, password salah, atau akun nonaktif
            if ($kUser !== null) {
                RateLimiter::hit($kUser, $cfg['window']); // Tambah hitungan gagal username
            }
            RateLimiter::hit($kIp, $cfg['window']); // Tambah hitungan gagal IP
            throw HttpException::unauthorized(self::PESAN_LOGIN_GAGAL); // Pesan gagal seragam (401)
        }

        if ($kUser !== null) {
            RateLimiter::clear($kUser); // Login sukses -> reset hitungan gagal username
        }
        $this->akunRepo->catatLogin($akun->idUser); // Update kolom waktu login terakhir di DB
        return $this->tokenInternal($akun); // Terbitkan token JWT internal (8 jam)
    }

    /** Ganti password sendiri (FR-AUTH-11): wajib password lama; token lama otomatis tidak berlaku. */
    public function changePassword(int $idUser, string $lama, string $baru, string $ip): array // Proses ubah password
    {
        $cfg  = Config::get('auth.rate_limit_login'); // Pakai rate limiter agar password lama tidak bisa ditebak
        $kKey = 'pw:user:' . $idUser;
        if (RateLimiter::count($kKey, $cfg['window']) >= $cfg['max']) {
            throw HttpException::tooManyRequests(); // 429 jika terlalu sering salah
        }

        $akun = $this->akunRepo->cariById($idUser); // Ambil akun dari DB
        if ($akun === null || !$akun->aktif()) {
            throw HttpException::unauthorized(); // Tolak 401 jika nonaktif
        }

        AuthValidator::passwordBaru($lama, $baru); // Validasi minimal 8 karakter & wajib beda dari password lama

        if (!password_verify($lama, $akun->kataSandiHash)) { // Cek apakah password lama cocok
            RateLimiter::hit($kKey, $cfg['window']); // Catat percobaan gagal
            throw HttpException::unprocessable('Password lama salah.', ['password_lama' => 'Password lama salah.']); // 422
        }

        $this->akunRepo->ubahPassword($idUser, password_hash($baru, PASSWORD_DEFAULT)); // Simpan hash baru + update kolom kata_sandi_diubah_pada
        RateLimiter::clear($kKey); // Reset rate limiter

        $akunBaru = $this->akunRepo->cariById($idUser);   // Token baru diterbitkan SETELAH perubahan (iat >= kata_sandi_diubah_pada)
        return $this->tokenInternal($akunBaru ?? $akun); // Kembalikan token baru (token lama otomatis mati di AuthMiddleware!)
    }

    private function tokenInternal(AkunPengguna $akun): array // Buat payload JWT untuk Admin/Guru
    {
        $ttl = (int) Config::get('auth.ttl_internal', 28800); // Masa berlaku 28.800 detik (8 jam)
        $token = JwtHelper::issue([
            'typ'  => 'internal', // Tipe token internal (ditolak di endpoint Wali)
            'sub'  => (string) $akun->idUser, // ID akun pengguna
            'role' => $akun->role, // Role (admin/guru) — tetap dicek ulang ke DB di AuthMiddleware
        ], $ttl);

        return [ // Bentuk data respons JSON login
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_in' => $ttl,
            'user'       => ['id_user' => $akun->idUser, 'username' => $akun->username, 'role' => $akun->role],
        ];
    }

    private static function dummyHash(): string // Hash palsu untuk menyamakan waktu proses password_verify()
    {
        return self::$dummyHash ??= password_hash('dummy-untuk-menyamakan-waktu', PASSWORD_DEFAULT);
    }

    // ------------------------------------------------------------ Wali Murid

    public function loginWali(string $nisn, string $ip): array // Login Wali Murid (cukup NISN 10 digit, akses read-only)
    {
        $cfg = Config::get('auth.rate_limit_wali'); // Aturan rate limit anti brute-force tebak NISN
        $formatOk = (bool) preg_match('/^\d{10}$/', $nisn); // Pastikan format tepat 10 digit angka
        $kNisn = $formatOk ? 'wali:nisn:' . $nisn : null;   // Catat batas percobaan per NISN
        $kIp   = 'wali:ip:' . $ip; // Catat batas percobaan per IP

        if (($kNisn !== null && RateLimiter::count($kNisn, $cfg['window']) >= $cfg['max'])
            || RateLimiter::count($kIp, $cfg['window']) >= $cfg['max_ip']) {
            throw HttpException::tooManyRequests(); // Blokir 429 jika nebak-nebak NISN berkali-kali
        }

        $siswa = $formatOk ? $this->siswaRepo->cariWaliAktifByNisn($nisn) : null; // Cari siswa AKTIF yang punya kelas di tahun aktif
        if ($siswa === null) { // Jika NISN tak ada / siswa lulus / pindah / belum punya kelas
            if ($kNisn !== null) {
                RateLimiter::hit($kNisn, $cfg['window']);
            }
            RateLimiter::hit($kIp, $cfg['window']);
            throw HttpException::unauthorized(self::PESAN_WALI_GAGAL); // Pesan gagal selalu seragam (401)
        }

        if ($kNisn !== null) {
            RateLimiter::clear($kNisn); // Sukses -> reset counter NISN
        }

        $ttl = (int) Config::get('auth.ttl_wali', 3600); // Masa berlaku singkat: 3.600 detik (60 menit)
        $token = JwtHelper::issue(['typ' => 'wali', 'id_siswa' => $siswa->idSiswa], $ttl); // Token khusus tipe "wali"

        return [
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_in' => $ttl,
            'siswa'      => ['nama_siswa' => $siswa->namaSiswa],
        ];
    }
}
