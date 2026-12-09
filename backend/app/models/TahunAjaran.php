<?php
declare(strict_types=1);

namespace App\Models;

// Model entitas immutable (readonly) untuk 1 periode tahun ajaran sekolah (tabel tahun_ajaran).
final class TahunAjaran
{
    public function __construct(
        // ID unik tahun ajaran (Primary Key id_tahun_ajaran)
        public readonly int $idTahunAjaran,
        // Label periode tahun ajaran (mis. '2025/2026')
        public readonly string $namaTahun,
        // Semester berjalan saat ini ('ganjil' atau 'genap')
        public readonly string $semesterAktif,   // ganjil | genap
        // Penanda apakah tahun ajaran ini sedang aktif (true = aktif; hanya 1 tahun ajaran aktif sekaligus)
        public readonly bool $statusAktif
    ) {}

    // Konversi objek TahunAjaran ke array asosiatif snake_case agar siap dikirim sebagai respons JSON API
    public function toArray(): array
    {
        return [
            'id_tahun_ajaran' => $this->idTahunAjaran,
            'nama_tahun'      => $this->namaTahun,
            'semester_aktif'  => $this->semesterAktif,
            'status_aktif'    => $this->statusAktif,
        ];
    }
}
