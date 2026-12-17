# Daftar Karyawan HRIS: AJAX dan Tabel/Kartu

## Perubahan

- Daftar karyawan menggunakan handler tabel AJAX global untuk filter, Reset, sorting, jumlah baris, pagination, URL/history, loading, dan error.
- GET biasa tetap menyajikan halaman penuh; `partial=1` mengembalikan HTML tabel dalam JSON.
- Aksi tetap memakai partial menu global karyawan dan permission/policy yang sudah ada.
- Mode Tabel/Kartu tersimpan per halaman dan tampilan kartu memberi label pada field karyawan.
- Query tetap dibatasi `Employee::visibleTo` dan perusahaan yang tersedia bagi pengguna.

## Verifikasi

- PHP lint, JavaScript syntax check, dan `git diff --check` dilakukan.
- Test aplikasi dan verifikasi browser belum dijalankan.
