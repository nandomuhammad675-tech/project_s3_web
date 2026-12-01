<?php
declare(strict_types=1);

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** Sheet "Rekap Absensi": satu baris per siswa; kelas ditulis di kolom (satu sheet untuk semua kelas). */
final class AbsensiExporter
{
    public const JUDUL = ['Tahun Ajaran', 'Semester', 'Kelas', 'No. Absen', 'NISN', 'Nama Siswa', 'Periode', 'Hadir', 'Sakit', 'Izin', 'Alpa', 'Total'];

    public static function tambah(Spreadsheet $wb, array $laporan): void
    {
        $meta = $laporan['meta'];
        $s = $wb->createSheet();
        $s->setTitle('Rekap Absensi');
        SheetHelper::header($s, 1, self::JUDUL);

        $baris = 1;
        $periode = SheetHelper::periode($meta);
        foreach ($laporan['kelas'] as $k) {
<<<<<<< HEAD
            foreach ($k['absensi'] as $r) {
                $baris++;
                SheetHelper::teks($s, 1, $baris, $meta['tahun_ajaran']);
                SheetHelper::teks($s, 2, $baris, ucfirst($meta['semester']));
                SheetHelper::teks($s, 3, $baris, $k['nama_kelas']);
                SheetHelper::angka($s, 4, $baris, $r['nomor_absen']);
                SheetHelper::teks($s, 5, $baris, $r['nisn']);
                SheetHelper::teks($s, 6, $baris, $r['nama_siswa']);
                SheetHelper::teks($s, 7, $baris, $periode);
                SheetHelper::angka($s, 8, $baris, $r['hadir']);
                SheetHelper::angka($s, 9, $baris, $r['sakit']);
                SheetHelper::angka($s, 10, $baris, $r['izin']);
                SheetHelper::angka($s, 11, $baris, $r['alpa']);
                SheetHelper::angka($s, 12, $baris, $r['total']);
=======
            if (!$k['absensi']) {
                continue;
            }
            $s = $wb->createSheet();
            $s->setTitle(SheetHelper::namaSheet($wb, 'ABS-' . $k['nama_kelas']));
            SheetHelper::judulSheet(
                $s,
                'REKAP ABSENSI KELAS ' . $k['nama_kelas'],
                'Tahun Ajaran ' . $meta['tahun_ajaran'] . ' | Semester ' . ucfirst($meta['semester']) . ' | Periode ' . SheetHelper::periode($meta)
            );
            SheetHelper::header($s, 4, self::JUDUL);
            $baris = 4;
            $urut = 0;
            foreach ($k['absensi'] as $r) {
                $baris++;
                // No = urutan baris (1, 2, 3, ...), tidak bergantung pada nomor absen yang bisa kosong.
                SheetHelper::angka($s, 1, $baris, ++$urut);
                SheetHelper::teks($s, 2, $baris, (string) $r['nisn']);
                SheetHelper::teks($s, 3, $baris, (string) $r['nama_siswa']);
                SheetHelper::angka($s, 4, $baris, (int) $r['hadir']);
                SheetHelper::angka($s, 5, $baris, (int) $r['sakit']);
                SheetHelper::angka($s, 6, $baris, (int) $r['izin']);
                SheetHelper::angka($s, 7, $baris, (int) $r['alpa']);
                SheetHelper::angka($s, 8, $baris, (int) $r['total']);
>>>>>>> 2fd33cd28b4c9649b8a65469341bc29225ed4ce9
            }
        }
        SheetHelper::bingkai($s, count(self::JUDUL), 2, $baris);
        SheetHelper::lebarOtomatis($s, count(self::JUDUL));
    }
}