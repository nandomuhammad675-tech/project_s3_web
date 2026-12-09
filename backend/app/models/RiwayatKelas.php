<?php
declare(strict_types=1);

namespace App\Models;

/** Penempatan siswa pada kelas di satu tahun ajaran. nomor_absen BUKAN credential login. */
// Model entitas immutable (readonly) hasil JOIN riwayat_kelas dengan data_siswa, kelas, dan tahun_ajaran.
final class RiwayatKelas
{
    public function __construct(
        // ID unik baris penempatan kelas (Primary Key id_riwayat)
        public readonly int $idRiwayat,
        // Foreign Key ke data_siswa.id_siswa
        public readonly int $idSiswa,
        // Nama lengkap siswa yang ditempatkan
        public readonly string $namaSiswa,
        // NISN resmi siswa (di database & JSON memakai kolom 'nisn_resmi')
        public readonly string $nisn,
        // Foreign Key ke kelas.id_kelas
        public readonly int $idKelas,
        // Nama rombel kelas (mis. '3A')
        public readonly string $namaKelas,
        // Tingkat kelas dalam angka (1 s.d. 6)
        public readonly int $tingkatKelas,
        // Foreign Key ke tahun_ajaran.id_tahun_ajaran
        public readonly int $idTahunAjaran,
        // Label tahun ajaran (mis. '2025/2026')
        public readonly string $namaTahun,
        // Nomor urut absen siswa di kelas (opsional/nullable; hanya untuk urutan daftar hadir, bukan untuk login)
        public readonly ?int $nomorAbsen
    ) {}

    // Konversi baris array hasil query SQL (fromRow) menjadi objek RiwayatKelas (memetakan 'nisn_resmi' -> $nisn)
    public static function dariBaris(array $r): self
    {
        return new self(
            (int) $r['id_riwayat'], (int) $r['id_siswa'], (string) $r['nama_siswa'], (string) $r['nisn_resmi'],
            (int) $r['id_kelas'], (string) $r['nama_kelas'], (int) $r['tingkat_kelas'],
            (int) $r['id_tahun_ajaran'], (string) $r['nama_tahun'],
            $r['nomor_absen'] === null ? null : (int) $r['nomor_absen']
        );
    }

    // Konversi objek RiwayatKelas ke array asosiatif snake_case (mengembalikan $nisn sebagai key 'nisn_resmi') untuk respons JSON API
    public function toArray(): array
    {
        return [
            'id_riwayat'      => $this->idRiwayat,
            'id_siswa'        => $this->idSiswa,
            'nama_siswa'      => $this->namaSiswa,
            'nisn_resmi'      => $this->nisn,
            'id_kelas'        => $this->idKelas,
            'nama_kelas'      => $this->namaKelas,
            'tingkat_kelas'   => $this->tingkatKelas,
            'id_tahun_ajaran' => $this->idTahunAjaran,
            'nama_tahun'      => $this->namaTahun,
            'nomor_absen'     => $this->nomorAbsen,
        ];
    }
}
