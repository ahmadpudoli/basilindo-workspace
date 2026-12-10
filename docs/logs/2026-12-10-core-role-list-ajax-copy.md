# Daftar Role Core: AJAX dan Copy — 2026-12-10

## Perubahan

- Menyelaraskan Role list dengan `.workspace-list-filter-form`, `.workspace-table-card`, `.workspace-data-table`, `.workspace-list-pagination`, dan dropdown aksi global.
- Pencarian, reset, sorting, pagination, dan pilihan jumlah baris memakai handler AJAX bersama serta respons `partial=1` berbentuk `{html}`.
- Menambahkan aksi Copy yang menghasilkan nama unik, menyalin guard dan permission, tidak menyalin assignment pengguna, dan melindungi `super_admin`.
- Copy hanya dapat dilakukan pengguna dengan permission create role; assignment pengguna role sumber tidak berubah.
- Requirement, checklist, dan route/controller diperbarui.

## Verifikasi

- Pemeriksaan sintaks PHP, JavaScript, daftar route, dan `git diff --check` dilakukan setelah implementasi.
- Test aplikasi tidak dijalankan.
