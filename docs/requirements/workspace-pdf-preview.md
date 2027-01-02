# Viewer PDF Workspace

## Tujuan

Menampilkan PDF dari dokumen privat langsung di dalam aplikasi pada desktop dan perangkat mobile, tanpa bergantung pada PDF viewer bawaan browser.

## Kriteria penerimaan

- Semua dialog dan area preview dokumen PDF Workspace, termasuk dokumen pendukung, lampiran nota, dan bukti pembayaran HRIS, memakai viewer aplikasi berbasis `pdfjs-dist`.
- Viewer langsung menampilkan seluruh halaman PDF berurutan dalam satu area gulir; kontrol navigasi halaman, zoom, dan unduh tetap tersedia.
- Preview mengambil PDF melalui URL aplikasi yang sudah dilindungi autentikasi dan otorisasi; object storage tetap privat.
- File gambar tetap memakai viewer gambar dan kontrol zoom yang tersedia.
- PDF hanya dimuat saat dialog ditampilkan dan resource viewer dilepas saat dialog ditutup.
- Navigasi halaman menggulir ke halaman terkait, sementara zoom merender ulang seluruh halaman dengan skala yang sama; dokumen panjang tetap dapat dijelajahi melalui gulir vertikal.
- Bila rendering gagal, tampilkan pesan yang jelas dan tautan unduh sebagai fallback.
- Deteksi PDF pada dokumen pendukung cuti/approval memakai MIME storage dan ekstensi object key agar MIME generik `application/octet-stream` tidak mengalihkan PDF ke iframe viewer bawaan browser.
- Popup pratinjau dari menu tabel harus memakai kontrol PDF.js yang sama dengan dialog detail; ikon menu “Lihat dokumen” memakai ikon dokumen.
- Modal pratinjau bersama merender toolbar dan area PDF.js dari partial Blade sejak awal; pembukaan modal hanya mengisi URL dokumen, sehingga kontrol tidak bergantung pada pembuatan markup runtime.
- Pada modal mobile, host PDF harus stretch mengikuti tinggi area preview agar toolbar tidak terpotong di atas viewport.
- Respons endpoint untuk preview tetap `inline`; endpoint/tautan unduh tetap mengirim file sebagai attachment.

## Implementasi

`pdfjs-dist` telah menjadi dependency aplikasi untuk thumbnail PDF. Viewer menggunakan dependency dan worker lokal yang sama agar rendering tidak bergantung pada CDN.
