/*
 * SI-KESA PWA Guru: klien API (TANPA DOM / tampilan).
 * Skrip biasa (bukan ES module): muat PERTAMA, sebelum file lain. Hasilnya di window.SIKESA.api.
 *
 * Konfigurasi (opsional), definisikan SEBELUM memuat skrip ini:
 *   window.SIKESA_CONFIG = { apiBase: 'https://…/backend/public', loginUrl: '…', tokenKey: 'sikesa_guru_token' };
 *
 * Kontrak endpoint: docs/KONTRAK_API.md
 */
(function (global) {
  'use strict';

  var SIKESA = (global.SIKESA = global.SIKESA || {}); // Namespace global window.SIKESA untuk semua modul PWA Guru
  var DEFAULTS = { // Pengaturan bawaan jika SIKESA_CONFIG tidak diisi di HTML
    apiBase: 'http://localhost/si-kesa/backend/public', // URL dasar backend API
    tokenKey: 'sikesa_guru_token', // Nama kunci penyimpanan token JWT di localStorage
    loginUrl: null // bila diisi, klien pindah ke alamat ini saat sesi berakhir (401)
  };
  var pendengarSesi = []; // Daftar callback yang dipanggil saat sesi berakhir (401)

  function cfg() {
    var c = {};
    var u = global.SIKESA_CONFIG || {};
    for (var k in DEFAULTS) c[k] = u[k] !== undefined ? u[k] : DEFAULTS[k];
    c.apiBase = String(c.apiBase).replace(/\/+$/, '');
    return c;
  }

  /** Kesalahan API. status 0 = jaringan/format respons bukan JSON. */
  function ApiError(status, message, errors) {
    var e = new Error(message);
    e.name = 'ApiError';
    e.status = status;
    e.errors = errors || {};
    return e;
  }
  ApiError.prototype = Object.create(Error.prototype);

  // ---- Manajemen Token JWT di localStorage browser ----
  function ambilToken() { // Baca token JWT tersimpan
    try { return global.localStorage.getItem(cfg().tokenKey); } catch (e) { return null; }
  }
  function simpanToken(t) { // Simpan token JWT setelah login / ganti password
    try { global.localStorage.setItem(cfg().tokenKey, t); } catch (e) { /* mode privat: abaikan */ }
  }
  function hapusToken() { // Hapus token lokal saat logout atau kena 401
    try { global.localStorage.removeItem(cfg().tokenKey); } catch (e) { /* abaikan */ }
  }

  /** Daftarkan fungsi yang dipanggil saat sesi berakhir (401). Tampilan memakainya untuk kembali ke login. */
  function onSesiBerakhir(fn) {
    if (typeof fn === 'function') pendengarSesi.push(fn); // Tambah listener
  }
  function sesiBerakhir(pesan) { // Dipicu otomatis saat API balas 401 Unauthorized
    hapusToken(); // 1. Hapus token lama dari browser
    pendengarSesi.forEach(function (fn) { try { fn(pesan); } catch (e) { /* jangan menggagalkan yang lain */ } }); // 2. Kabari semua listener
    if (typeof global.dispatchEvent === 'function' && typeof global.CustomEvent === 'function') {
      global.dispatchEvent(new global.CustomEvent('sikesa:sesi-berakhir', { detail: { pesan: pesan } })); // 3. Kirim event global browser
    }
    var url = cfg().loginUrl; // Ambil alamat halaman login
    if (url && global.location) global.location.assign(url); // 4. Arahkan balik ke halaman login
  }

  function qs(query) {
    var bagian = [];
    Object.keys(query || {}).forEach(function (k) {
      var v = query[k];
      if (v === null || v === undefined || v === '') return;
      bagian.push(encodeURIComponent(k) + '=' + encodeURIComponent(v));
    });
    return bagian.length ? '?' + bagian.join('&') : '';
  }

  function buatHeader(opsi, adaBody) { // Susun header HTTP (Accept, Content-Type, Authorization Bearer)
    var h = { Accept: 'application/json' }; // Minta balasan JSON
    if (adaBody) h['Content-Type'] = 'application/json'; // Beri tahu server body berformat JSON
    var t = opsi.auth === false ? null : ambilToken(); // Ambil token dari localStorage (kecuali login: auth=false)
    if (t) h.Authorization = 'Bearer ' + t; // Tempel token JWT di header Authorization
    return h;
  }

  function pesanJaringan() { // Pesan standar saat server/XAMPP mati atau offline
    return 'Tidak dapat terhubung ke server. Periksa koneksi internet lalu coba lagi.';
  }

  function ubahKeError(res, json, opsi) { // Ubah respons gagal HTTP jadi objek ApiError
    var pesan = (json && json.message) || 'Terjadi gangguan, coba lagi.'; // Pakai pesan dari backend jika ada
    if (res.status === 401 && opsi.auth !== false) sesiBerakhir(pesan); // Kena 401 -> hapus token & tendang ke login
    return ApiError(res.status, pesan, json && json.errors); // Kembalikan ApiError beserta detail error per kolom
  }

  /**
   * request(metode, path, { query, body, auth = true, penuh = false })
   * Mengembalikan `data` dari respons sukses ({success,message,data}); penuh:true mengembalikan seluruh badan.
   * Melempar ApiError. 401 pada permintaan bertoken => token dihapus + pemberitahuan sesi berakhir.
   */
  function request(metode, path, opsi) { // Fungsi inti pemanggil REST API pakai fetch()
    opsi = opsi || {};
    var adaBody = opsi.body !== undefined && opsi.body !== null; // Cek apakah kirim body JSON
    var url = cfg().apiBase + path + qs(opsi.query); // Gabungkan base URL + path + query string

    return global.fetch(url, { // Kirim HTTP request ke backend
      method: metode, // GET / POST / PUT / DELETE
      headers: buatHeader(opsi, adaBody), // Header JSON + Bearer token
      body: adaBody ? JSON.stringify(opsi.body) : undefined // Ubah objek JS jadi teks JSON
    }).then(function (res) {
      return res.text().then(function (teks) { // Baca balasan mentah sebagai teks dulu agar aman
        var json = null;
        try { json = teks ? JSON.parse(teks) : null; } catch (e) { json = null; } // Parse JSON
        if (!res.ok || !json || json.success !== true) { // Jika status bukan 2xx atau success !== true
          if (json === null && res.ok) throw ApiError(0, 'Respons server tidak dapat dibaca.'); // Respons rusak
          throw ubahKeError(res, json, opsi); // Lempar ApiError (400/401/403/409/422/500)
        }
        return opsi.penuh ? json : json.data; // Default kembalikan langsung isi `json.data`
      });
    }, function () {
      throw ApiError(0, pesanJaringan()); // Gagal koneksi jaringan (status 0)
    });
  }

  /** Unduh berkas (mis. Excel). Mengembalikan { blob, namaFile }. Token dikirim lewat header, bukan URL. */
  function unduh(path, query) { // Khusus download Excel (.xlsx) agar tetap bawa token JWT di header
    return global.fetch(cfg().apiBase + path + qs(query), {
      method: 'GET',
      headers: buatHeader({}, false) // Kirim header Authorization: Bearer <token>
    }).then(function (res) {
      var tipe = (res.headers.get('Content-Type') || '').toLowerCase(); // Cek tipe file balasan
      if (!res.ok || tipe.indexOf('application/json') === 0) { // Jika gagal (balasan JSON error 401/403/422)
        return res.text().then(function (teks) {
          var json = null;
          try { json = JSON.parse(teks); } catch (e) { json = null; }
          throw ubahKeError(res, json, {}); // Lempar ApiError agar tampil pesan error di UI
        });
      }
      return res.blob().then(function (blob) { // Sukses: baca file biner Excel sebagai Blob
        var m = /filename="?([^";]+)"?/i.exec(res.headers.get('Content-Disposition') || ''); // Baca nama file dari header server
        return { blob: blob, namaFile: m ? m[1] : 'laporan.xlsx' }; // Kembalikan Blob + nama file
      });
    }, function () {
      throw ApiError(0, pesanJaringan());
    });
  }

  /** Memicu penyimpanan berkas di browser (satu-satunya bagian yang menyentuh document). */
  function simpanBlob(blob, namaFile) { // Buat link <a download> sementara untuk menyimpan file Blob ke komputer
    var url = global.URL.createObjectURL(blob); // Buat URL sementara di memori browser
    var a = global.document.createElement('a'); // Buat tag <a> tak terlihat
    a.href = url; // Arahkan ke Blob
    a.download = namaFile; // Set nama file unduhan (mis. laporan-ganjil-2026-2027-3A.xlsx)
    global.document.body.appendChild(a);
    a.click(); // Klik otomatis untuk mulai download
    global.document.body.removeChild(a); // Hapus tag <a> sementara
    global.setTimeout(function () { global.URL.revokeObjectURL(url); }, 1000); // Bersihkan memori URL Blob
  }

  SIKESA.api = {
    ApiError: ApiError,
    request: request,
    get: function (p, query) { return request('GET', p, { query: query }); },
    post: function (p, body) { return request('POST', p, { body: body }); },
    put: function (p, body) { return request('PUT', p, { body: body }); },
    del: function (p) { return request('DELETE', p); },
    unduh: unduh,
    simpanBlob: simpanBlob,
    ambilToken: ambilToken,
    simpanToken: simpanToken,
    hapusToken: hapusToken,
    onSesiBerakhir: onSesiBerakhir,
    config: cfg
  };
})(typeof window !== 'undefined' ? window : globalThis);
