/* SI-KESA PWA Guru | Service Worker
 * - Berkas statis (assets/): cache dulu, perbarui di latar belakang.
 * - Halaman: jaringan dulu; offline => halaman cadangan.
 * - /api/* TIDAK PERNAH di-cache. */
// Versi cache aset statis; naikkan nomor versi saat rilis agar cache lama dibersihkan otomatis.
const VERSION = "sikesa-guru-v8";

// Tahap instalasi Service Worker: langsung aktif tanpa menunggu tab lama ditutup.
self.addEventListener("install", (event) => {
  self.skipWaiting();
});

// Tahap aktivasi: hapus seluruh cache versi lama selain VERSION lalu ambil alih kontrol tab aktif.
self.addEventListener("activate", (event) => {
  event.waitUntil(
    caches
      .keys()
      .then((keys) =>
        Promise.all(
          keys.filter((k) => k !== VERSION).map((k) => caches.delete(k)),
        ),
      ),
  );
  self.clients.claim();
});

// Intersepsi seluruh request HTTP dari PWA untuk menentukan strategi caching.
self.addEventListener("fetch", (event) => {
  const req = event.request;
  // Abaikan request non-GET (POST/PUT/DELETE) agar mutasi data langsung ke server.
  if (req.method !== "GET") return;
  const url = new URL(req.url);
  // Hanya tangani aset/halaman dari origin sendiri; biarkan domain eksternal (CDN) lewat langsung.
  if (url.origin !== self.location.origin) return;
  // Aturan keamanan & kesegaran data: endpoint /api/* tidak pernah di-cache oleh Service Worker.
  if (url.pathname.includes("/api/")) return;

  // Strategi Stale-While-Revalidate untuk aset statis (/assets/, kecuali folder /vidio/):
  // tampilkan dari cache terlebih dulu jika ada, sambil memperbarui cache di latar belakang.
  if (url.pathname.includes("/assets/") && !url.pathname.includes("/vidio/")) {
    event.respondWith(
      caches.match(req).then((hit) => {
        const fresh = fetch(req)
          .then((res) => {
            if (res.ok)
              caches.open(VERSION).then((c) => c.put(req, res.clone()));
            return res;
          })
          .catch(() => hit);
        return hit || fresh;
      }),
    );
    return;
  }

  // Strategi Network-First untuk navigasi halaman PHP/HTML:
  // coba jaringan dulu; jika offline/gagal, tampilkan halaman fallback HTML sederhana.
  if (req.mode === "navigate") {
    event.respondWith(
      fetch(req).catch(
        () =>
          new Response(
            '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' +
              '<title>Tidak ada koneksi</title><body style="font-family:system-ui;padding:2rem;max-width:32rem;margin:auto">' +
              "<h1>Tidak ada koneksi</h1><p>Terjadi gangguan, coba lagi setelah internet tersambung.</p>" +
              '<button onclick="location.reload()" style="padding:.6rem 1rem">Coba lagi</button></body>',
            { headers: { "Content-Type": "text/html; charset=utf-8" } },
          ),
      ),
    );
  }
});
