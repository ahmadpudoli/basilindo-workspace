# Filter otomatis dari KPI Ringkasan Reimbursement

## Perubahan

- Enam KPI Ringkasan Reimbursement menjadi tombol yang dapat diakses dengan mouse atau keyboard.
- Klik KPI menerapkan filter status pengajuan/pembayaran terkait melalui form AJAX dan kembali ke halaman pertama.
- Filter lain seperti periode, perusahaan, kategori, kata kunci, dan rentang nominal tetap dipertahankan.
- KPI Total menghapus filter status pengajuan dan pembayaran yang sedang aktif.

## Verifikasi

- Validasi sintaks PHP, kompilasi Blade melalui penghapusan cache view, dan `git diff --check`.
- Test otomatis tidak dijalankan.
