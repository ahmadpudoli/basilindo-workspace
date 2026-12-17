# Daftar Antrean Email Core: AJAX dan Tabel/Kartu

## Perubahan

- Daftar antrean email menggunakan handler AJAX bersama untuk filter, Reset, KPI status, sorting, jumlah baris, pagination, browser history, loading, dan error.
- Respons `partial=1` merender partial daftar; GET biasa tetap menjadi fallback.
- Aksi detail dan retry memakai popup menu global; authorization retry dan konfirmasi tetap dipertahankan.
- Mode Tabel/Kartu disimpan pada `localStorage`, dengan layout kartu berlabel yang memuat field penting.
- Body email tetap tidak dirender.

## Verifikasi

- Pemeriksaan kode dan `git diff --check` dilakukan.
- Test aplikasi dan verifikasi browser belum dijalankan.

## Risiko tersisa

- Tampilan akhir dan perilaku interaksi masih perlu dikonfirmasi pada browser aplikasi.
