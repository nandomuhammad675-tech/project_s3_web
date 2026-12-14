<?php
/**
 * Konten tetap sekolah (teks profil). Satu sumber untuk Beranda dan halaman Profil. Ubah di sini saja.
 * Data yang berubah-ubah (guru, kegiatan, galeri, dst.) TIDAK ada di sini: semuanya dari database lewat API.
 */
return [
    'visi' => 'Terwujudnya Murid Berkarakter,Berakhlak Mulia, Cerdas, Mandiri, dan Berbudaya Lingkungan.',
    'misi' => [
        'Menyelenggarakan pembelajaran dan pembiasaan untuk menumbuhkan akhlak mulia melalui praktik ibadah dan nilai-nilai moral.',
        'Meningkatkan kolaborasi dengan orang tua dan masyarakat dalam mewujudkan sekolah cakap digital, kreatif, inovatif, dan peduli lingkungan.',
        'Mengembangkan kemandirian Murid melalui program pengembangan diri dan pemberian tanggung jawab.',
        'Membudayakan perilaku peduli dan cinta lingkungan melalui kegiatan edukasi dan aksi nyata.',
    ],
    'sambutan' => [
        'Selamat datang di SD Negeri Kedungsari 1. Kami percaya bahwa pendidikan dasar adalah pondasi utama pembentukan jiwa. Setiap anak memiliki keunikan dan potensi tersendiri yang kami rawat dengan penuh ketulusan, rasa aman, dan kasih sayang.',
        'Melalui kerja sama erat bersama para orang tua, kami berkomitmen memberikan generasi yang berakhlak mulia, berwawasan luas, serta siap menyongsong masa depan dengan percaya diri.',
    ],
    'sejarah' => [
        ['judul' => '26 Januari 1953', 'isi' => [
            'SDN Kedungsari 1 merupakan salah satu sekolah jenjang SD berstatus Negeri yang berada di wilayah Kec. Tarokan, Kab. Kediri, Jawa Timur. SDN Kedungsari 1 didirikan pada tanggal 26 Januari 1953 dengan Nomor SK Pendirian yang berada dalam naungan Kementerian Pendidikan dan Kebudayaan. Dalam kegiatan pembelajaran, sekolah yang memiliki 200 siswa ini dibimbing oleh 12 guru yang profesional di bidangnya. Kepala Sekolah SDN Kedungsari 1 saat ini adalah Fipin Nur Widyarini. Operator yang bertanggung jawab adalah Eka Puspitasari.',
            'Dengan adanya keberadaan SDN Kedungsari 1, diharapkan dapat memberikan kontribusi dalam mencerdaskan anak bangsa di wilayah Kec. Tarokan, Kab. Kediri.']],
        ['judul' => 'Akreditasi dan Sertifikasi', 'isi' => [
            'Sekolah ini telah terakreditasi B dengan Nomor SK Akreditasi 1334/BAN-SM/SK/2019 pada tanggal 30 November 2019.']],
        ['judul' => 'Peserta Didik', 'isi' => [
            'Pada tahun 2026 SDN Kedungsari 1 memiliki total 200 siswa yang terdiri dari 95 siswa laki-laki dan 105 siswa perempuan, di mana jumlah siswa perempuan lebih banyak dari siswa laki-laki.']],
    ],
    // PPDB: isi persyaratan sesuai ketentuan resmi sekolah. Dikosongkan = bagian Persyaratan menampilkan ajakan menghubungi sekolah.
    'ppdb' => [
        'persyaratan' => [],          // contoh: ['Fotokopi akta kelahiran', 'Fotokopi Kartu Keluarga', 'Pas foto 3x4']
        'catatan'     => 'Pastikan data yang dimasukkan sesuai dengan dokumen resmi. Hubungi sekolah jika ada pertanyaan.',
    ],
    'hari' => ['senin' => 'Senin', 'selasa' => 'Selasa', 'rabu' => 'Rabu', 'kamis' => 'Kamis', 'jumat' => "Jum'at", 'sabtu' => 'Sabtu'],
];
