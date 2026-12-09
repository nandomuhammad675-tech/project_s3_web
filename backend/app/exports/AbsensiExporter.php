<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Exports; // Namespace kelas-kelas ekspor Excel

use PhpOffice\PhpSpreadsheet\Spreadsheet; // Objek workbook utama PhpSpreadsheet (wadah kumpulan sheet)

/**
 * Absensi: SATU SHEET PER KELAS (kelas tidak pernah digabung).
 *  - tambah():       rekap semester (Hadir/Sakit/Izin/Alpa per siswa), dipakai Laporan Excel.
 *  - tambahDetail(): daftar catatan harian, dipakai Data Akademik.
 */
final class AbsensiExporter // Pembentuk sheet Excel absensi (rekap semester maupun detail harian)
{
    public const JUDUL = ['No', 'NISN', 'Nama Siswa', 'Hadir', 'Sakit', 'Izin', 'Alpa', 'Total']; // Daftar header kolom untuk sheet rekap absensi

    public static function tambah(Spreadsheet $wb, array $laporan): void // Tambahkan sheet rekap absensi per kelas ke workbook laporan semester
    {
        $meta = $laporan['meta']; // Ambil metadata tahun ajaran, semester, dan periode
        foreach ($laporan['kelas'] as $k) { // Loop setiap kelas pada data laporan
            if (!$k['absensi']) { // Lewati kelas jika tidak memiliki data absensi
                continue;
            }
            $s = $wb->createSheet(); // Buat tab/sheet baru di dalam workbook PhpSpreadsheet
            $s->setTitle(SheetHelper::namaSheet($wb, 'ABS-' . $k['nama_kelas'])); // Beri nama tab unik berawalan "ABS-"
            SheetHelper::judulSheet( // Tulis judul utama di A1 dan info periode di A2
                $s,
                'REKAP ABSENSI KELAS ' . $k['nama_kelas'],
                'Tahun Ajaran ' . $meta['tahun_ajaran'] . ' | Semester ' . ucfirst($meta['semester']) . ' | Periode ' . SheetHelper::periode($meta)
            );
            SheetHelper::header($s, 4, self::JUDUL); // Tulis & styling baris header kolom pada baris 4 + freeze pane
            $baris = 4; // Mulai posisi baris dari header (data pertama masuk baris 5)
            $urut = 0; // Penghitung nomor urut siswa
            foreach ($k['absensi'] as $r) { // Isi rekap absensi satu per satu siswa ke baris Excel
                $baris++;
                // No = urutan baris (1, 2, 3, ...), tidak bergantung pada nomor absen yang bisa kosong.
                SheetHelper::angka($s, 1, $baris, ++$urut); // Kolom A: No urut (numerik)
                SheetHelper::teks($s, 2, $baris, (string) $r['nisn']); // Kolom B: NISN sebagai string agar nol depan aman
                SheetHelper::teks($s, 3, $baris, (string) $r['nama_siswa']); // Kolom C: Nama siswa (string aman)
                SheetHelper::angka($s, 4, $baris, (int) $r['hadir']); // Kolom D: Jumlah hari hadir
                SheetHelper::angka($s, 5, $baris, (int) $r['sakit']); // Kolom E: Jumlah hari sakit
                SheetHelper::angka($s, 6, $baris, (int) $r['izin']); // Kolom F: Jumlah hari izin
                SheetHelper::angka($s, 7, $baris, (int) $r['alpa']); // Kolom G: Jumlah hari alpa
                SheetHelper::angka($s, 8, $baris, (int) $r['total']); // Kolom H: Total catatan absensi
            }
            SheetHelper::bingkai($s, count(self::JUDUL), 5, $baris); // Pasang border tipis untuk seluruh sel data (baris 5..akhir)
            SheetHelper::lebarOtomatis($s, count(self::JUDUL)); // Hitung & atur lebar tiap kolom agar teks tidak terpotong
        }
    }

    /** @param array<int, array<string, mixed>> $rows baris absensi harian (tanggal, nisn, nama_siswa, nama_kelas, status, semester) */
    public static function tambahDetail(Spreadsheet $wb, array $meta, array $rows): void // Tambahkan sheet detail catatan absensi harian per kelas (ekspor Data Akademik)
    {
        $judul = ['Tanggal', 'NISN', 'Nama Siswa', 'Status', 'Semester', 'Dicatat oleh']; // Header kolom untuk tabel detail absensi harian
        foreach (self::perKelas($rows) as $nama => $list) { // Kelompokkan baris per kelas lalu buat 1 sheet untuk tiap kelas
            $s = $wb->createSheet(); // Buat sheet baru di workbook
            $s->setTitle(SheetHelper::namaSheet($wb, 'ABS-' . $nama)); // Beri nama sheet "ABS-<KELAS>" yang valid & unik
            SheetHelper::judulSheet($s, 'DATA ABSENSI KELAS ' . $nama, $meta['keterangan']); // Tulis judul (A1) dan keterangan filter (A2)
            SheetHelper::header($s, 4, $judul); // Tulis & styling header kolom di baris 4
            $baris = 4; // Data harian mulai ditulis di baris 5
            foreach ($list as $r) { // Tulis setiap catatan absensi harian ke sel
                $baris++;
                SheetHelper::teks($s, 1, $baris, SheetHelper::tanggal($r['tanggal'])); // Kolom A: Tanggal format DD/MM/YYYY
                SheetHelper::teks($s, 2, $baris, (string) $r['nisn']); // Kolom B: NISN siswa
                SheetHelper::teks($s, 3, $baris, (string) $r['nama_siswa']); // Kolom C: Nama siswa
                SheetHelper::teks($s, 4, $baris, ucfirst((string) $r['status'])); // Kolom D: Status (Hadir/Sakit/Izin/Alpa)
                SheetHelper::teks($s, 5, $baris, ucfirst((string) $r['semester'])); // Kolom E: Semester (Ganjil/Genap)
                SheetHelper::teks($s, 6, $baris, (string) ($r['nama_guru'] ?? '')); // Kolom F: Nama guru pencatat
            }
            SheetHelper::bingkai($s, count($judul), 5, $baris); // Beri border tipis ke semua baris data
            SheetHelper::lebarOtomatis($s, count($judul)); // Sesuaikan lebar kolom berdasarkan isi tabel
        }
    }

    /** @return array<string, array<int, array<string, mixed>>> nama kelas => baris (urutan kelas mengikuti data) */
    public static function perKelas(array $rows): array // Helper pengelompok baris data berdasarkan nama kelas
    {
        $out = []; // Map [nama_kelas => daftar baris]
        foreach ($rows as $r) { // Masukkan tiap baris ke bucket kelasnya masing-masing
            $out[(string) $r['nama_kelas']][] = $r;
        }
        ksort($out, SORT_NATURAL); // Urutkan nama kelas secara natural (mis. 1A, 2A, ..., 10A)
        return $out; // Kembalikan data yang sudah terkelompok per kelas
    }
}