/*
 * SI-KESA PWA Guru: absensi harian + status absensi kelas (TANPA DOM). Bergantung pada apiClient.js.
 * Klien TIDAK mengirim id_kelas/id_tahun_ajaran/semester/id_guru: server mengisinya.
 */
(function (global) { // IIFE agar variabel lokal aman
  'use strict'; // Mode ketat JS

  var api = global.SIKESA.api; // Ambil helper pemanggil API
  var STATUS = ['hadir', 'sakit', 'izin', 'alpa']; // 4 status kehadiran yang sah

  function dua(n) { return (n < 10 ? '0' : '') + n; } // Pad angka 1 digit jadi 2 digit (mis. 5 -> "05")

  /** Tanggal hari ini di perangkat, format YYYY-MM-DD. */
  function hariIni() { // Ambil tanggal hari ini format YYYY-MM-DD
    var d = new Date(); // Waktu sekarang di browser
    return d.getFullYear() + '-' + dua(d.getMonth() + 1) + '-' + dua(d.getDate()); // Gabungkan YYYY-MM-DD
  }

  /** Hari Minggu (non-efektif otomatis). Sabtu efektif. Server tetap menolak 422 bila dilanggar. */
  function adalahMinggu(tanggal) { // Cek apakah tanggal adalah hari Minggu (getUTCDay() === 0)
    var p = String(tanggal).split('-'); // Pecah [YYYY, MM, DD]
    return new Date(Date.UTC(+p[0], +p[1] - 1, +p[2])).getUTCDay() === 0; // true jika Minggu
  }

  /**
   * GET /api/guru/absensi?date= => { tanggal, status_kelas: sudah|belum|libur,
   *   items: [{ id_siswa, nama_siswa, nomor_absen, id_absensi|null, status|null }] }
   * Bila status_kelas === 'libur', tampilan menonaktifkan tombol simpan.
   */
  function lihat(tanggal) { // Ambil daftar siswa + status absensinya di tanggal tersebut
    return api.get('/api/guru/absensi', { date: tanggal }); // Panggil GET /api/guru/absensi
  }

  /** GET /api/guru/dasbor/absensi => { tanggal, id_kelas, nama_kelas, status }. */
  function statusKelas(tanggal) { // Ambil status ringkas absen kelas untuk kartu Dasbor
    return api.get('/api/guru/dasbor/absensi', { date: tanggal }); // Panggil GET dasbor absensi
  }

  /** Hitung ringkasan "Hadir 28, Sakit 1, Izin 1, Alpa 0" dari pilihan { id_siswa: status } atau daftar baris. */
  function ringkasan(pilihan, jumlahSiswa) { // Hitung total tiap status untuk tampil di header absensi
    var hasil = { hadir: 0, sakit: 0, izin: 0, alpa: 0, belumDiisi: 0 }; // Counter awal 0 semua
    var nilai = Array.isArray(pilihan) // Bisa terima array baris maupun objek { id_siswa: status }
      ? pilihan.map(function (r) { return r.status; })
      : Object.keys(pilihan || {}).map(function (k) { return pilihan[k]; });
    nilai.forEach(function (s) { if (STATUS.indexOf(s) !== -1) hasil[s]++; }); // Tambah hitungan sesuai status
    var terisi = hasil.hadir + hasil.sakit + hasil.izin + hasil.alpa; // Jumlah siswa yang sudah dipilih
    hasil.belumDiisi = typeof jumlahSiswa === 'number' ? Math.max(0, jumlahSiswa - terisi) : 0; // Hitung sisa belum diisi
    return hasil;
  }

  /** Tombol "Semua Hadir": pilihan { id_siswa: 'hadir' } untuk seluruh baris. */
  function semuaHadir(baris) { // Set semua siswa jadi "hadir" sekaligus saat klik tombol cepat
    var p = {};
    baris.forEach(function (r) { p[r.id_siswa] = 'hadir'; }); // Isi tiap id_siswa dengan 'hadir'
    return p;
  }

  /**
   * Simpan absensi satu tanggal, baru maupun koreksi, sehingga bagi pengguna menyimpan dua kali tetap berhasil.
   *   awal    = items dari lihat(tanggal)         (membawa id_absensi dan status yang tersimpan)
   *   pilihan = { id_siswa: 'hadir'|'sakit'|'izin'|'alpa' } hasil pilihan Guru
   * Server tidak menimpa lewat POST, jadi: siswa tanpa catatan => satu POST (batch); siswa bercatatan yang
   * statusnya berubah => PUT per catatan; yang tidak berubah dilewati.
   * Mengembalikan { baru, diperbarui, tanpaPerubahan, gagal: [{ id_siswa, pesan }] }.
   * POST yang ditolak (mis. 422 hari libur) melempar ApiError; kegagalan PUT dikumpulkan di `gagal`.
   */
  function simpan(tanggal, awal, pilihan) { // INTI SIMPAN 2X: pisahkan data baru (POST) vs koreksi (PUT)
    var baru = [], ubah = [], sama = 0; // 3 keranjang: belum pernah absen, status berubah, status tetap
    var peta = {}; // Peta cepat id_siswa -> data awal dari server
    awal.forEach(function (r) { peta[r.id_siswa] = r; }); // Isi peta dari hasil lihat()

    for (var k in pilihan) { // Loop semua pilihan guru di layar
      var id = Number(k), status = pilihan[k], r = peta[id]; // Ambil id_siswa, status baru, dan data awal
      if (!r) return Promise.reject(api.ApiError(422, 'Siswa ' + id + ' tidak ada di daftar kelas.', { id_siswa: String(id) })); // Validasi siswa
      if (STATUS.indexOf(status) === -1) { // Validasi status harus 1 dari 4 nilai sah
        return Promise.reject(api.ApiError(422, 'Status kehadiran tidak valid.', { status: 'Pilih hadir, sakit, izin, atau alpa.' }));
      }
      if (r.id_absensi === null || r.id_absensi === undefined) baru.push({ id_siswa: id, status: status }); // Belum punya catatan -> masuk keranjang POST
      else if (r.status !== status) ubah.push({ id_siswa: id, id_absensi: r.id_absensi, status: status }); // Sudah ada & status berubah -> masuk keranjang PUT
      else sama++; // Sudah ada & status tidak berubah -> lewati
    }

    var hasil = { baru: 0, diperbarui: 0, tanpaPerubahan: sama, gagal: [] }; // Ringkasan hasil simpan
    var langkah = Promise.resolve(); // Rantai Promise berurutan

    if (baru.length) { // Jika ada siswa baru yang belum diabsen hari ini
      langkah = langkah.then(function () {
        return api.post('/api/guru/absensi', { tanggal: tanggal, items: baru }).then(function () { hasil.baru = baru.length; }); // Kirim 1x POST batch
      });
    }
    ubah.forEach(function (u) { // Untuk setiap siswa yang statusnya diubah (koreksi)
      langkah = langkah.then(function () {
        return api.put('/api/guru/absensi/' + u.id_absensi, { status: u.status }).then( // Kirim PUT per id_absensi (anti 409!)
          function () { hasil.diperbarui++; }, // Sukses koreksi
          function (e) { hasil.gagal.push({ id_siswa: u.id_siswa, pesan: e.message }); } // Catat jika ada yang gagal
        );
      });
    });
    return langkah.then(function () { return hasil; }); // Kembalikan ringkasan jumlah baru/diperbarui/gagal
  }

  global.SIKESA.absensi = { // Ekspos semua fungsi ke window.SIKESA.absensi
    STATUS: STATUS, hariIni: hariIni, adalahMinggu: adalahMinggu, lihat: lihat, statusKelas: statusKelas,
    ringkasan: ringkasan, semuaHadir: semuaHadir, simpan: simpan
  };
})(typeof window !== 'undefined' ? window : globalThis);
