# Daftar Perusahaan: AJAX dan Tabel/Kartu

## Perubahan

- Filter, Reset, jumlah baris, sorting, pagination, URL/history, loading, dan error memakai handler tabel AJAX global.
- Partial `partial=1` mengembalikan `{html}`; GET biasa tetap menjadi fallback.
- Aksi edit dan arsip ditempatkan dalam popup menu global; perusahaan terintegrasi tetap tidak dapat diarsipkan.
- Pilihan Tabel/Kartu tersimpan per halaman dan kartu memuat identitas perusahaan serta seluruh kolom.
- Policy `viewAny`, scope `visibleTo`, dan otorisasi pada route show/edit/delete dipertahankan.

## Verifikasi

- PHP lint, JavaScript syntax check, dan `git diff --check` dilakukan.
- Test aplikasi dan verifikasi browser belum dijalankan.
