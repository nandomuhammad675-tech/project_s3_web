<?php
declare(strict_types=1);

namespace App\Models;

// Model entitas immutable (readonly) untuk 1 rombel/kelas pada suatu tahun ajaran (gabungan tabel kelas, tahun_ajaran, guru wali, & jumlah siswa).
final class Kelas
{
    public function __construct(
        // ID unik kelas (Primary Key id_kelas)
        public readonly int $idKelas,
        // Foreign Key ke tahun_ajaran.id_tahun_ajaran
        public readonly int $idTahunAjaran,
        // Label tahun ajaran kelas ini (mis. '2025/2026')
        public readonly string $namaTahun,
        // Tingkat jenjang kelas dalam angka (1 s.d. 6 untuk SD)
        public readonly int $tingkatKelas,
        // Nama rombel kelas (mis. '1A', '6B')
        public readonly string $namaKelas,
        // Foreign Key ke data_guru.id_guru sebagai wali kelas (null jika belum ditetapkan)
        public readonly ?int $idGuruWali,
        // Nama lengkap guru wali kelas (null jika belum ditetapkan)
        public readonly ?string $namaGuruWali,
        // Total siswa yang terdaftar pada kelas ini (hasil agregasi COUNT dari riwayat_kelas)
        public readonly int $jumlahSiswa
    ) {}

    // Konversi baris array hasil query SQL (fromRow) menjadi objek entitas Kelas dengan casting tipe ketat
    public static function dariBaris(array $r): self
    {
        return new self(
            (int) $r['id_kelas'], (int) $r['id_tahun_ajaran'], (string) $r['nama_tahun'], (int) $r['tingkat_kelas'],
            (string) $r['nama_kelas'], $r['id_guru_wali'] === null ? null : (int) $r['id_guru_wali'],
            $r['nama_guru_wali'], (int) $r['jumlah_siswa']
        );
    }

    // Konversi objek Kelas ke array asosiatif snake_case agar siap dikirim sebagai respons JSON API
    public function toArray(): array
    {
        return [
            'id_kelas'        => $this->idKelas,
            'id_tahun_ajaran' => $this->idTahunAjaran,
            'nama_tahun'      => $this->namaTahun,
            'tingkat_kelas'   => $this->tingkatKelas,
            'nama_kelas'      => $this->namaKelas,
            'id_guru_wali'    => $this->idGuruWali,
            'nama_guru_wali'  => $this->namaGuruWali,
            'jumlah_siswa'    => $this->jumlahSiswa,
        ];
    }
}
