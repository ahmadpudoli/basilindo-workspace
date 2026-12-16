# Penyesuaian style halaman Master wilayah

## Perubahan

- Form tambah, ubah, dan filter memakai kelas floating field global serta font form standar Workspace; font monospace khusus dihilangkan dari input kode dan tabel.
- Tombol Reset dan Terapkan memakai `.workspace-filter-actions`; tombol Terapkan juga memakai `.workspace-filter-apply` agar warna dan state mengikuti filter global.
- Varian global `.workspace-filter-actions--spaced` memberi jarak dan radius penuh agar kedua tombol terbaca sebagai aksi terpisah.
- Tombol navigasi ke Pengaturan HRIS diseragamkan ke ukuran tombol kecil Workspace.
- Aturan letter-spacing judul yang semula diterapkan ke seluruh kontainer teks kini dibatasi ke kicker; judul, deskripsi, form, tabel, dan tombol mengikuti font global.

## Verifikasi

- Meninjau markup halaman, partial tabel, serta aturan global form dan filter.
- Build dan test otomatis tidak dijalankan.
