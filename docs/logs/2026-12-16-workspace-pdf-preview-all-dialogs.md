# Penyamaan semua preview PDF Workspace

## Perubahan

- Menginventarisasi jalur preview dokumen PDF interaktif di Workspace.
- Menggunakan viewer PDF.js bersama untuk preview umum, dokumen pendukung cuti/approval, lampiran nota reimbursement, bukti pembayaran, serta lampiran yang sedang dipilih pada form klaim.
- Semua viewer menyediakan navigasi halaman, zoom, indikator halaman, dan unduh. Rendering gambar tetap menggunakan preview gambar.
- Viewer hanya mengambil PDF lewat endpoint aplikasi yang sudah terotorisasi; jalur unduh tetap memakai disposition attachment.
- Lembar cetak klaim tetap merender lampiran sebagai isi dokumen cetak dan bukan dialog preview interaktif.
- Memperbaiki pemilihan viewer dokumen pendukung cuti/approval: MIME generik dari object storage kini ditimpa menjadi `application/pdf` jika object key berekstensi `.pdf`, sehingga dialog detail memilih PDF.js.
- Popup dari menu tabel cuti memakai branch viewer PDF.js untuk MIME PDF yang dinormalisasi atau URL berekstensi PDF; ikon “Lihat dokumen” diganti dari printer menjadi dokumen.
- Memastikan kontrol PDF popup tabel dirender langsung dari partial Blade yang sama, lalu URL dimasukkan sebelum modal membuka PDF.js; jalur ini tidak lagi mengandalkan pembuatan markup toolbar secara runtime.
- Memperbaiki clipping toolbar pada modal mobile: host PDF mengikuti tinggi penuh area flex preview, sehingga kontrol halaman/zoom/unduh berada di dalam viewport modal.

## Verifikasi

- `node --check workspace/resources/js/app.js` dijalankan.
- Seluruh Blade view yang diubah berhasil dikompilasi melalui Blade compiler.
- `git diff --check` dijalankan.
- Build Vite berhasil; ada peringatan ukuran chunk PDF.js, yang dimuat secara dinamis saat preview PDF dibuka.
- `php artisan view:cache` tidak selesai dalam batas waktu; syntax Blade tetap diverifikasi secara langsung.
- Belum diuji langsung pada Android atau Safari iOS.
- Browser/runtime deployment belum diverifikasi langsung; pastikan asset Vite terbaru ikut terdeploy agar listener dialog PDF.js aktif.

## Risiko tersisa

- Validasi visual lintas perangkat perlu dilakukan pada Android dan Safari iOS.
