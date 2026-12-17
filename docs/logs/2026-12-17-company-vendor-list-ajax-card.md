# Daftar Vendor: AJAX dan Tabel/Kartu

## Perubahan

- Filter, Reset, jumlah baris, sorting, pagination, URL/history, loading, dan error menggunakan handler tabel AJAX global.
- Partial `partial=1` mengembalikan `{html}`; GET biasa tetap menjadi fallback.
- Aksi Edit dan Arsip memakai popup menu global sesuai policy vendor.
- Pilihan Tabel/Kartu tersimpan per halaman; mode kartu memberi label pada seluruh informasi vendor.
- Scope query vendor dan authorization yang sudah berlaku dipertahankan.
- Memperbaiki request partial agar tetap memuat daftar perusahaan operasional yang diperlukan untuk memvalidasi scope filter.

## Verifikasi

- PHP lint, JavaScript syntax check, dan `git diff --check` dilakukan; request AJAX partial tidak lagi memanggil `modelKeys()` pada collection biasa.
- Test aplikasi dan verifikasi browser belum dijalankan.
