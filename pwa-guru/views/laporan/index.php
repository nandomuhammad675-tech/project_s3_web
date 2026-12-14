<?php
$active_menu = 'laporan';
$page_title = 'Laporan';
$page_scripts = ['laporan.js', 'page-laporan.js'];
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/sidebar.php';
?>
<script>window.SIKESA_PAGE = { butuhPengajar: true };</script>

<div class="flex-1 flex flex-col h-full relative overflow-hidden bg-[#f7f6f0]">
    <?php require_once __DIR__ . '/../layouts/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto px-10 py-6 flex flex-col relative">
        <div class="shrink-0 mb-5">
            <h2 class="text-[26px] font-bold text-[#1f2937] mb-1 leading-tight" data-kelas-awalan="Laporan Kelas">Laporan</h2>
            <p id="lpSubJudul" class="text-[13px] text-gray-500">Pratinjau dan unduh laporan semester tahun ajaran aktif (bisa memilih semester Ganjil atau Genap).</p>
        </div>

        <div class="max-w-3xl w-full">
            <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 mb-3.5">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-xl bg-[#f7f6f0] text-[#455a2d] flex items-center justify-center text-xl shrink-0">
                        <i class="ph ph-file-text"></i>
                    </div>
                    <div>
                        <h3 class="text-[15px] font-bold text-[#1f2937] leading-none mb-1">Laporan Akademik</h3>
                        <p id="lpDesc" class="text-xs text-gray-500">File Excel berisi rekap absensi dan rekap nilai per semester. Nilai dipisah per mata pelajaran (satu sheet per mapel) dengan kolom UH, ASTS, dan ASAS.</p>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="text-xs font-bold text-[#1f2937] mb-1 block">Tahun Ajaran</label>
                    <div class="w-full border border-gray-200 rounded-xl px-3 py-2 text-[13px] text-[#1f2937] bg-gray-50/50 flex items-center justify-between">
                        <span id="lpTahun">&nbsp;</span>
                        <span class="bg-[#eff6ff] text-[#3b82f6] px-2 py-0.5 rounded-[5px] text-[10px] font-bold tracking-wide">Otomatis</span>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="text-xs font-bold text-[#1f2937] mb-1 block">Semester</label>
                    <div class="inline-flex bg-[#f7f6f0] rounded-full p-1 items-center">
                        <button type="button" id="lpSemGanjil" data-sem="ganjil" class="bg-[#eba048] text-white px-5 py-1 rounded-full text-xs font-bold shadow-sm transition">Ganjil</button>
                        <button type="button" id="lpSemGenap" data-sem="genap" class="text-gray-500 hover:text-[#1f2937] px-5 py-1 rounded-full text-xs font-bold transition">Genap</button>
                    </div>
                </div>

                <!-- Kelas: statis untuk Wali Kelas, dropdown pilih kelas untuk Guru Mapel -->
                <div class="mb-4" id="lpKelasStaticWrap">
                    <label class="text-xs font-bold text-[#1f2937] mb-1 block">Kelas</label>
                    <div class="w-full border border-gray-200 rounded-xl px-3 py-2 text-[13px] text-[#1f2937] bg-gray-50/50 flex items-center justify-between">
                        <span id="lpKelas">&nbsp;</span>
                        <span class="bg-gray-100 text-gray-500 px-2 py-0.5 rounded-[5px] text-[10px] font-bold tracking-wide">Otomatis</span>
                    </div>
                </div>

                <div class="mb-4" id="lpKelasSelectWrap" hidden>
                    <label class="text-xs font-bold text-[#1f2937] mb-1 block" for="lpKelasSelect">Kelas</label>
                    <select id="lpKelasSelect" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-[13px] text-[#1f2937] bg-white focus:outline-none focus:border-[#eba048]">
                        <option value="">Semua kelas yang diajar</option>
                    </select>
                </div>

                <div class="mb-4 grid grid-cols-1 gap-3">
                    <div id="lpSiswaWrap">
                        <label class="text-xs font-bold text-[#1f2937] mb-1 block" for="lpSiswa">Siswa</label>
                        <select id="lpSiswa" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-[13px] text-[#1f2937] bg-white focus:outline-none focus:border-[#eba048]">
                            <option value="">Semua siswa</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-bold text-[#1f2937] mb-1 block" for="lpMapel">Mata pelajaran (untuk nilai)</label>
                        <select id="lpMapel" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-[13px] text-[#1f2937] bg-white focus:outline-none focus:border-[#eba048]">
                            <option value="">Semua mata pelajaran</option>
                        </select>
                    </div>
                </div>

                <div class="mb-4" id="lpJenisWrap">
                    <label class="text-xs font-bold text-[#1f2937] mb-1 block" for="lpJenis">Isi file Excel</label>
                    <select id="lpJenis" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-[13px] text-[#1f2937] bg-white focus:outline-none focus:border-[#eba048]">
                        <option value="semua">Absensi dan nilai</option>
                        <option value="absensi">Absensi saja</option>
                        <option value="nilai">Nilai saja</option>
                    </select>
                </div>

                <div class="w-full h-[1px] bg-gray-100 mb-4"></div>
                <div id="lpPesan" hidden class="mb-4 rounded-xl px-3 py-2 text-xs font-medium"></div>

                <div class="flex items-center justify-end gap-2.5">
                    <button type="button" id="lpPratinjau" class="px-4 py-2 rounded-xl border border-[#455a2d] text-[#455a2d] font-bold text-xs hover:bg-[#f7f6f0] transition flex items-center gap-1.5">
                        <i class="ph ph-eye text-sm"></i> Lihat Pratinjau
                    </button>
                    <button type="button" id="lpUnduh" class="px-4 py-2 rounded-xl bg-[#eba048] text-white font-bold text-xs hover:bg-orange-500 transition shadow-sm flex items-center gap-1.5">
                        <i class="ph ph-download-simple text-sm"></i> Unduh Excel
                    </button>
                </div>
            </div>

            <div id="lpHasil" hidden class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 mb-3.5 overflow-x-auto"></div>

            <div class="bg-[#fffbeb] border border-[#fef08a] rounded-xl p-3 flex items-center gap-2.5 shadow-sm">
                <i class="ph ph-warning text-[#d97706] text-lg mb-0.5"></i>
                <p class="text-xs text-[#d97706] font-medium">Anda dapat mengekspor laporan semester Ganjil maupun Genap pada tahun ajaran aktif.</p>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
