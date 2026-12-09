<?php
declare(strict_types=1);

namespace App\Models;

// Model entitas immutable (readonly) untuk data profil Guru gabungan tabel data_guru, akun_pengguna, dan kelas wali aktif.
final class Guru
{
    public function __construct(
        // ID unik guru (Primary Key id_guru)
        public readonly int $idGuru,
        // Foreign Key ke akun_pengguna.id_user milik guru ini
        public readonly int $idUser,
        // Username akun login internal milik guru
        public readonly string $username,
        // Status akun login guru ('aktif' atau 'nonaktif')
        public readonly string $statusAkun,
        // Nomor Induk Pegawai guru (boleh null jika belum/tidak punya NIP)
        public readonly ?string $nip,
        // Nama lengkap guru
        public readonly string $namaGuru,
        // Jabatan guru di sekolah (opsional/nullable)
        public readonly ?string $jabatan,
        // Path/URL relatif foto profil guru (opsional/nullable)
        public readonly ?string $fotoProfil,
        // Alamat email guru (opsional/nullable)
        public readonly ?string $email,
        // Nomor telepon/HP guru (opsional/nullable)
        public readonly ?string $noTelepon,
        // ID kelas yang sedang diampu sebagai wali di tahun ajaran aktif (null jika bukan wali kelas)
        public readonly ?int $idKelasAktif,
        // Nama kelas yang sedang diampu di tahun ajaran aktif (null jika bukan wali kelas)
        public readonly ?string $kelasAktif
    ) {}

    // Konversi array hasil query SQL (fromRow) menjadi objek entitas Guru dengan casting tipe ketat
    public static function dariBaris(array $r): self
    {
        return new self(
            (int) $r['id_guru'], (int) $r['id_user'], (string) $r['username'], (string) $r['status_akun'],
            $r['nip'], (string) $r['nama_guru'], $r['jabatan'], $r['foto_profil'], $r['email'], $r['no_telepon'],
            $r['id_kelas_aktif'] === null ? null : (int) $r['id_kelas_aktif'], $r['kelas_aktif']
        );
    }

    // Konversi objek Guru ke array asosiatif snake_case agar siap dikirim sebagai respons JSON API
    public function toArray(): array
    {
        return [
            'id_guru'        => $this->idGuru,
            'id_user'        => $this->idUser,
            'username'       => $this->username,
            'status_akun'    => $this->statusAkun,
            'nip'            => $this->nip,
            'nama_guru'      => $this->namaGuru,
            'jabatan'        => $this->jabatan,
            'foto_profil'    => $this->fotoProfil,
            'email'          => $this->email,
            'no_telepon'     => $this->noTelepon,
            'id_kelas_aktif' => $this->idKelasAktif,
            'kelas_aktif'    => $this->kelasAktif,
        ];
    }
}
