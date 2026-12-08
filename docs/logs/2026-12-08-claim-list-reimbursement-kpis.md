# KPI pada daftar reimbursement pribadi

## Perubahan

- Menyatukan tampilan KPI daftar reimbursement pribadi dengan panel enam kolom dan gradasi yang digunakan ringkasan reimbursement.
- KPI menampilkan jumlah dan nilai per mata uang untuk seluruh pengajuan, status workflow, dan status pembayaran.
- Klik KPI menerapkan filter status pengajuan/pembayaran melalui AJAX; filter lain dipertahankan.
- Menggunakan partial KPI yang sama untuk render awal dan respons AJAX agar tampilannya konsisten setelah refresh tabel.

## Verifikasi

- Validasi sintaks PHP, kompilasi Blade melalui penghapusan cache view, dan `git diff --check`.
- Test otomatis tidak dijalankan.
