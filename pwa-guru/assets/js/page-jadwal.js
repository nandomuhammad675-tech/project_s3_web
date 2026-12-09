/* SI-KESA PWA Guru | halaman Jadwal Pelajaran (CRUD kelas sendiri). Memakai SIKESA.jadwal, referensi, ui. */
// Controller halaman Jadwal Pelajaran: mengatur tab semester, grid 6 hari, modal input multi-baris, dan dialog hapus.
(function () {
  'use strict';
  var S = window.SIKESA, J = S.jadwal, U = S.ui;
  var $ = function (id) { return document.getElementById(id); };
  var NAMA_HARI = { senin: 'Senin', selasa: 'Selasa', rabu: 'Rabu', kamis: 'Kamis', jumat: 'Jumat', sabtu: 'Sabtu' };

  // State halaman: semester aktif, jadwal termuat, daftar referensi mapel, item edit, dan target konfirmasi hapus.
  var st = { semester: 'ganjil', items: [], mapel: [], edit: null, memuat: false, targetHapus: null, delBusy: false };

  // Memperbarui gaya aktif pada tab semester Ganjil/Genap.
  function tab() {
    ['ganjil', 'genap'].forEach(function (s) {
      var b = $('tab' + U.cap(s));
      b.className = 'pb-2.5 text-[13px] transition-colors border-b-2 ' +
        (s === st.semester ? 'border-[#eba048] text-[#eba048] font-bold' : 'border-transparent text-gray-500 hover:text-gray-800 font-semibold');
    });
  }

  // Merender 6 kartu hari (Senin-Sabtu) dari hasil pengelompokan SIKESA.jadwal.perHari(st.items).
  function render() {
    var grid = $('gridJadwal');
    var per = J.perHari(st.items);
    grid.innerHTML = J.HARI.map(function (h) {
      var list = per[h];
      var isi = list.length
        ? '<div class="divide-y divide-gray-50">' + list.map(function (j) {
            return '<div class="flex items-center gap-4 px-5 py-3">' +
              '<div class="flex flex-col text-xs font-bold text-[#455a2d] w-12 shrink-0"><span>' + U.esc(j.jam_mulai.slice(0, 5)) + '</span><span class="text-gray-400">' + U.esc(j.jam_selesai.slice(0, 5)) + '</span></div>' +
              '<div class="flex-1 min-w-0"><h4 class="font-bold text-gray-800 text-sm truncate">' + U.esc(j.nama_mapel) + '</h4>' +
              (j.keterangan ? '<p class="text-xs text-gray-500 truncate">' + U.esc(j.keterangan) + '</p>' : '') + '</div>' +
              '<div class="flex gap-1 shrink-0">' +
              '<button type="button" data-ubah="' + j.id_jadwal + '" class="w-8 h-8 rounded-lg hover:bg-gray-100 text-gray-500 flex items-center justify-center" title="Ubah"><i class="ph ph-pencil-simple text-lg"></i></button>' +
              '<button type="button" data-hapus="' + j.id_jadwal + '" class="w-8 h-8 rounded-lg hover:bg-red-50 text-red-500 flex items-center justify-center" title="Hapus"><i class="ph ph-trash text-lg"></i></button>' +
              '</div></div>';
          }).join('') +
          '<div class="px-5 py-2.5 bg-gray-50/40 flex justify-end">' +
            '<button type="button" data-tambah="' + h + '" class="text-xs text-[#eba048] font-bold hover:underline flex items-center gap-1"><i class="ph ph-plus"></i> Tambah mata pelajaran</button>' +
          '</div></div>'
        : '<div class="px-5 py-4 flex items-center justify-between text-sm text-gray-400"><span class="flex items-center gap-2"><i class="ph ph-calendar-x text-lg"></i> Belum ada jadwal</span>' +
          '<button type="button" data-tambah="' + h + '" class="text-[#eba048] font-bold hover:underline flex items-center gap-1"><i class="ph ph-plus"></i> Tambah</button></div>';
      return '<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">' +
        '<div class="flex items-center justify-between px-5 py-3 bg-[#f7f6f0] border-b border-gray-100">' +
        '<div class="flex items-center gap-2 font-bold text-[#455a2d] text-sm"><i class="ph ph-calendar-blank"></i> ' + NAMA_HARI[h] + '</div>' +
        '<span class="text-xs text-gray-500">' + list.length + ' pelajaran</span></div>' + isi + '</div>';
    }).join('');
  }

  // Mengambil jadwal kelas untuk semester terpilih lewat GET /api/guru/jadwal lalu merender grid.
  function muat() {
    tab();
    $('gridJadwal').innerHTML = '<div class="skel h-32"></div><div class="skel h-32"></div>';
    return J.daftar({ semester: st.semester }).then(function (items) { st.items = items; render(); },
      function (err) {
        $('gridJadwal').innerHTML = '<div class="col-span-full bg-red-50 border border-red-200 text-red-700 rounded-xl p-5 text-sm">' + U.esc(U.pesanGalat(err)) + '</div>';
      });
  }

  /* ---------- modal tambah/ubah ---------- */
  function galat(map) {
    document.querySelectorAll('#formJadwal [data-err]').forEach(function (p) {
      var m = map && map[p.getAttribute('data-err')];
      p.hidden = !m; p.textContent = m || '';
    });
  }
  function alertForm(t) { var a = $('jdAlert'); a.hidden = !t; a.textContent = t || ''; }

  // Membuka modal tambah/ubah jadwal; saat tambah baru otomatis menyambung jam terakhir hari tersebut (+35 menit).
  function buka(item, hariAwal) {
    st.edit = item || null;
    $('modalJudul').textContent = item ? 'Ubah Jadwal' : 'Tambah Jadwal';
    $('jdSemester').value = item ? item.semester : st.semester;
    $('jdHari').value = item ? item.hari : (hariAwal || 'senin');
    $('jdBaris').innerHTML = '';
    if (item) {
      tambahBaris({ id_mapel: item.id_mapel, mulai: item.jam_mulai.slice(0, 5), selesai: item.jam_selesai.slice(0, 5), ket: item.keterangan || '' });
    } else {
      var per = J.perHari(st.items);
      var listHari = per[$('jdHari').value] || [];
      var jamTerakhir = listHari.length ? listHari[listHari.length - 1].jam_selesai.slice(0, 5) : '07:00';
      tambahBaris({ id_mapel: null, mulai: jamTerakhir, selesai: ke(dariJam(jamTerakhir) + 35), ket: '' });
    }
    $('jdTambahBaris').hidden = false;
    $('jdHint').hidden = false;
    // Saat mode ubah, semester dikunci agar slot tidak berpindah semester secara tidak sengaja.
    $('jdSemester').disabled = !!item;
    galat(null); alertForm('');
    var m = $('modalJadwal'), o = $('modalOverlay'), c = $('modalContent');
    m.classList.remove('hidden');
    setTimeout(function () { o.classList.remove('opacity-0'); o.classList.add('opacity-100'); c.classList.remove('scale-95', 'opacity-0'); c.classList.add('scale-100', 'opacity-100'); }, 10);
  }
  function tutup() {
    var m = $('modalJadwal'), o = $('modalOverlay'), c = $('modalContent');
    o.classList.remove('opacity-100'); o.classList.add('opacity-0');
    c.classList.remove('scale-100', 'opacity-100'); c.classList.add('scale-95', 'opacity-0');
    setTimeout(function () { m.classList.add('hidden'); }, 300);
  }

  /* ---------- modal konfirmasi hapus (Tailwind murni - identik PWA Admin) ---------- */
  var dDlg = $('dlg-hapus'), dTarget = $('dlg-hapus-target'), dMsg = $('dlg-hapus-msg'),
      dOk = $('dlg-hapus-ok'), dCancel = $('dlg-hapus-cancel');

  function setDelBusy(on) {
    st.delBusy = on;
    dOk.disabled = on;
    dOk.textContent = on ? 'Menghapus...' : 'Hapus';
  }

  function closeDelete() {
    if (st.delBusy) return;
    dDlg.classList.add('hidden');
    dDlg.classList.remove('flex');
    st.targetHapus = null;
  }

  function openDelete(item) {
    if (!item) return;
    st.targetHapus = item;
    $('dlg-hapus-title').textContent = 'Hapus Jadwal';
    var hari = NAMA_HARI[item.hari] || item.hari;
    var jam = item.jam_mulai.slice(0, 5) + '–' + item.jam_selesai.slice(0, 5);
    dTarget.innerHTML = U.esc(hari) + ' (' + U.esc(jam) + ') &middot; <strong>' + U.esc(item.nama_mapel) + '</strong>';
    dMsg.hidden = true;
    dMsg.textContent = '';
    setDelBusy(false);
    dDlg.classList.remove('hidden');
    dDlg.classList.add('flex');
    dCancel.focus();
  }

  dCancel.addEventListener('click', closeDelete);
  dDlg.addEventListener('click', function (e) { if (e.target === dDlg) closeDelete(); });

  // Konfirmasi hapus jadwal: kirim DELETE /api/guru/jadwal/{id} dengan proteksi delBusy terhadap klik ganda.
  dOk.addEventListener('click', function () {
    if (st.delBusy || !st.targetHapus) return;
    var target = st.targetHapus;
    setDelBusy(true);
    J.hapus(Number(target.id_jadwal)).then(function () {
      closeDelete();
      U.toast('Jadwal dihapus.');
      return muat();
    }, function (err) {
      dMsg.textContent = U.pesanGalat(err);
      dMsg.hidden = false;
    }).then(function () {
      setDelBusy(false);
    });
  });

  $('modalJadwal').addEventListener('click', function (e) { if (e.target.closest('[data-tutup]')) tutup(); });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    if (!dDlg.classList.contains('hidden')) return closeDelete();
    if (!$('modalJadwal').classList.contains('hidden')) tutup();
  });

  /* ---------- baris mapel + jam ---------- */
  // Helper konversi menit <-> string "HH:MM" untuk perhitungan otomatis durasi 1 jam pelajaran (35 menit).
  function ke(menit) { var m = Math.max(0, Math.min(23 * 60 + 59, menit)); return U.dua(Math.floor(m / 60)) + ':' + U.dua(m % 60); }
  function dariJam(j) { var p = String(j || '').split(':'); return (+p[0] || 0) * 60 + (+p[1] || 0); }

  // Menambahkan satu baris input (mapel, jam mulai, jam selesai, keterangan) ke dalam modal form.
  function tambahBaris(nilai) {
    var wadah = $('jdBaris');
    var terakhir = wadah.lastElementChild;
    var mulai = (nilai && nilai.mulai) ? nilai.mulai : (terakhir ? terakhir.querySelector('[data-f=selesai]').value : '07:00');
    var selesai = (nilai && nilai.selesai) ? nilai.selesai : ke(dariJam(mulai) + 35);
    var opsi = st.mapel.map(function (m) { return '<option value="' + m.id_mapel + '"' + (nilai && nilai.id_mapel === m.id_mapel ? ' selected' : '') + '>' + U.esc(m.nama_mapel) + '</option>'; }).join('');
    var d = document.createElement('div');
    d.className = 'border border-gray-200 rounded-xl p-3 bg-gray-50/60';
    d.innerHTML =
      '<div class="flex items-center gap-2 mb-2">' +
        '<select data-f="mapel" aria-label="Mata pelajaran" class="flex-1 border border-gray-200 rounded-lg p-2.5 text-sm font-medium bg-white focus:outline-none focus:border-[#eba048]">' + opsi + '</select>' +
        '<button type="button" data-hapus-baris class="w-9 h-9 rounded-lg text-red-500 hover:bg-red-50 flex items-center justify-center shrink-0" aria-label="Hapus baris"><i class="ph ph-trash text-lg"></i></button>' +
      '</div>' +
      '<div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2">' +
        '<input type="time" step="300" data-f="mulai" value="' + mulai + '" aria-label="Jam mulai" class="border border-gray-200 rounded-lg p-2.5 text-sm font-bold bg-white focus:outline-none focus:border-[#eba048]">' +
        '<span class="text-gray-400 text-sm">sampai</span>' +
        '<input type="time" step="300" data-f="selesai" value="' + selesai + '" aria-label="Jam selesai" class="border border-gray-200 rounded-lg p-2.5 text-sm font-bold bg-white focus:outline-none focus:border-[#eba048]">' +
      '</div>' +
      '<input type="text" data-f="ket" maxlength="100" value="' + U.esc(nilai ? nilai.ket : '') + '" placeholder="Keterangan (opsional)" class="mt-2 w-full border border-gray-200 rounded-lg p-2 text-xs bg-white focus:outline-none focus:border-[#eba048]">';
    wadah.appendChild(d);
    // Jika jam mulai diubah, otomatis geser jam selesai +35 menit selama guru belum menyunting jam selesai secara manual.
    var mu = d.querySelector('[data-f=mulai]'), se = d.querySelector('[data-f=selesai]');
    mu.addEventListener('change', function () { if (!se.dataset.manual) se.value = ke(dariJam(mu.value) + 35); });
    se.addEventListener('change', function () { se.dataset.manual = '1'; });
    pasangTombolHapus();
  }
  // Menyembunyikan tombol hapus baris bila hanya tersisa 1 baris agar form selalu memiliki minimal 1 slot.
  function pasangTombolHapus() {
    var semua = $('jdBaris').children;
    for (var i = 0; i < semua.length; i++) semua[i].querySelector('[data-hapus-baris]').hidden = semua.length === 1;
  }
  $('jdTambahBaris').addEventListener('click', function () { tambahBaris(); });
  $('jdBaris').addEventListener('click', function (e) {
    var b = e.target.closest('[data-hapus-baris]'); if (!b) return;
    b.closest('.border').remove(); pasangTombolHapus();
  });

  // Membaca seluruh baris input dinamis menjadi array objek jadwal siap validasi & kirim.
  function bacaBaris() {
    return Array.prototype.map.call($('jdBaris').children, function (d) {
      return {
        id_mapel: Number(d.querySelector('[data-f=mapel]').value) || null,
        jam_mulai: d.querySelector('[data-f=mulai]').value,
        jam_selesai: d.querySelector('[data-f=selesai]').value,
        keterangan: d.querySelector('[data-f=ket]').value.trim() || null
      };
    });
  }

  // Submit modal jadwal: cek kelengkapan & bentrok antarbaris di klien, lalu simpan berurutan (PUT baris pertama saat edit + POST baris lainnya).
  $('formJadwal').addEventListener('submit', function (e) {
    e.preventDefault();
    galat(null); alertForm('');
    var semester = st.edit ? st.edit.semester : $('jdSemester').value, hari = $('jdHari').value;
    var baris = bacaBaris();
    // Validasi lokal: tiap baris wajib lengkap, jam_selesai > jam_mulai, dan tidak saling tumpang tindih.
    for (var i = 0; i < baris.length; i++) {
      var b = baris[i];
      if (!b.id_mapel || !b.jam_mulai || !b.jam_selesai) { alertForm('Lengkapi mata pelajaran dan jam pada baris ' + (i + 1) + '.'); return; }
      if (b.jam_selesai <= b.jam_mulai) { alertForm('Baris ' + (i + 1) + ': jam selesai harus setelah jam mulai.'); return; }
      for (var j = 0; j < i; j++) { if (b.jam_mulai < baris[j].jam_selesai && baris[j].jam_mulai < b.jam_selesai) { alertForm('Jam baris ' + (i + 1) + ' bertabrakan dengan baris ' + (j + 1) + '.'); return; } }
    }
    var edit = st.edit, btn = $('jdSimpan'); btn.disabled = true;
    var ok = 0, gagal = [];
    var rantai = Promise.resolve();
    baris.forEach(function (b, idx) {
      rantai = rantai.then(function () {
        var data = { semester: semester, hari: hari, id_mapel: b.id_mapel, jam_mulai: b.jam_mulai, jam_selesai: b.jam_selesai, keterangan: b.keterangan };
        var aksi = (edit && idx === 0) ? J.ubah(edit.id_jadwal, data) : J.buat(data);
        return aksi.then(function () { ok++; }, function (err) {
          if (err && err.status === 401) throw err;
          gagal.push('Baris ' + (idx + 1) + ': ' + U.pesanGalat(err));
        });
      });
    });
    rantai.then(function () {
      if (gagal.length) { alertForm((ok ? ok + ' tersimpan. ' : '') + gagal.join(' ')); }
      else { U.toast(edit ? (ok > 1 ? 'Jadwal diperbarui & ' + (ok - 1) + ' jadwal ditambahkan.' : 'Jadwal diperbarui.') : ok + ' jadwal ditambahkan.'); tutup(); }
      st.semester = semester;
      return muat();
    }, function (err) { alertForm(U.pesanGalat(err)); }).then(function () { btn.disabled = false; });
  });

  /* ---------- peristiwa ---------- */
  // Event klik tab semester, tombol tambah mengambang (FAB), dan delegasi aksi tambah/ubah/hapus pada kartu hari.
  $('tabGanjil').addEventListener('click', function () { st.semester = 'ganjil'; muat(); });
  $('tabGenap').addEventListener('click', function () { st.semester = 'genap'; muat(); });
  $('fabJadwal').addEventListener('click', function () { buka(null); });
  $('gridJadwal').addEventListener('click', function (e) {
    var t = e.target.closest('[data-tambah]'), u = e.target.closest('[data-ubah]'), h = e.target.closest('[data-hapus]');
    if (t) return buka(null, t.getAttribute('data-tambah'));
    if (u) {
      var idUbah = Number(u.getAttribute('data-ubah'));
      var itUbah = st.items.filter(function (x) { return x.id_jadwal === idUbah; })[0];
      if (itUbah) buka(itUbah);
      return;
    }
    if (h) {
      var idHapus = Number(h.getAttribute('data-hapus'));
      var itHapus = st.items.filter(function (x) { return x.id_jadwal === idHapus; })[0];
      if (itHapus) openDelete(itHapus);
    }
  });

  // Inisialisasi: pilih semester aktif dari S.me, muat daftar mapel (GET /api/guru/mapel), lalu muat jadwal kelas.
  S.me.then(function (me) {
    if (!me || !me.kelas) return;
    if (me.tahun_ajaran && me.tahun_ajaran.semester_aktif) st.semester = me.tahun_ajaran.semester_aktif;
    return S.referensi.mapel().then(function (m) {
      st.mapel = m || [];
      return muat();
    });
  }).catch(function (err) { if (err && err.status !== 401) U.toast(U.pesanGalat(err), 'error'); });
})();