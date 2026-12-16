# Viewer PDF dalam aplikasi untuk mobile

## Perubahan

- Mengganti iframe PDF pada dialog dokumen pendukung HRIS dengan viewer aplikasi berbasis `pdfjs-dist`.
- Viewer menyediakan navigasi halaman, zoom, indikator halaman, tombol unduh, dan fallback unduh jika render gagal.
- Viewer meminta dokumen melalui URL aplikasi yang ada; validasi otorisasi dan storage privat pada endpoint tetap digunakan.
- Preview gambar tetap menggunakan viewer gambar yang sudah tersedia.
- Dependency `pdfjs-dist` dan worker dipakai dari bundle lokal, tanpa CDN.

## Verifikasi

- `node --check workspace/resources/js/app.js` dijalankan.
- `git diff --check` dijalankan.
- `npm.cmd run build` berhasil; Vite hanya memberi peringatan ukuran chunk karena PDF.js. PDF.js tetap dimuat secara dinamis saat diperlukan.
- Kompilasi Blade lewat `php artisan view:cache` tidak selesai dalam batas waktu dan dihentikan.
- Belum diuji langsung pada perangkat Android atau Safari iOS.

## Risiko tersisa

- Verifikasi tampilan lintas perangkat perlu dilakukan pada perangkat Android dan Safari iOS.
- Build memberi peringatan chunk PDF.js di atas 500 kB; worker dan runtime PDF.js tetap terpisah dari chunk awal aplikasi.
