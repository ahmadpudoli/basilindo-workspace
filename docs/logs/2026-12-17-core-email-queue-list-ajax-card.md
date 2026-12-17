# Daftar Antrean Email Core: AJAX dan Tabel/Kartu

## Perubahan

- Daftar antrean email menggunakan handler AJAX bersama untuk filter, Reset, KPI status, sorting, jumlah baris, pagination, browser history, loading, dan error.
- Respons `partial=1` merender partial daftar; GET biasa tetap menjadi fallback.
- Aksi detail dan retry memakai popup menu global; authorization retry dan konfirmasi tetap dipertahankan.
- Mode Tabel/Kartu disimpan pada `localStorage`, dengan layout kartu berlabel yang memuat field penting.
- Body email tetap tidak dirender.

## Verifikasi

- Perbaikan lanjutan mode Kartu: semua sel dibuat selebar kartu, termasuk sel subjek yang sebelumnya dibatasi `max-width`; separator kini membentang ke tepi kartu.
- Perapihan lanjutan: status, percobaan, waktu antrean, dan waktu terkirim memakai dua kolom, tetap dua kolom di layar kecil.
- Verifikasi browser mengonfirmasi setiap sel memiliki lebar 340.9 px pada kartu selebar 342.7 px dan separator terlihat pada semua baris field kecuali aksi terakhir.
- Pemeriksaan `git diff --check` dilakukan.
- Test aplikasi tidak dijalankan.

## Risiko tersisa

- Tidak ada risiko visual yang diketahui; verifikasi dilakukan pada kartu yang tampil di browser.
