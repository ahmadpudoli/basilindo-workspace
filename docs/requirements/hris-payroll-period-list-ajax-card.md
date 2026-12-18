# Requirement daftar Periode Penggajian HRIS

## Tujuan

Pengguna berwenang mengelola dan menemukan periode penggajian lembur tanpa reload penuh, dengan tetap menjaga izin payroll dan status periode.

## Acceptance criteria

- Filter nama periode, perusahaan, status, Reset, jumlah baris, sorting, dan pagination memperbarui daftar via AJAX tanpa reload penuh.
- Filter dikirim saat Terapkan atau Enter; jumlah baris dan pagination langsung memuat data melalui AJAX.
- Request `partial=1` mengembalikan JSON `{ "html": "..." }`; GET biasa tetap merender halaman penuh.
- Loading/error, pembatalan request lama, URL query string, serta browser history ditangani handler tabel global.
- Reset mengembalikan seluruh kontrol ke default, termasuk sort, arah, limit, dan halaman.
- Pilihan jumlah baris divalidasi server-side pada 10/25/50/100. Sorting server-side tetap memakai whitelist dengan indikator arah.
- Aksi Detail/Cetak/Edit berada dalam popup menu global; Edit hanya tersedia untuk periode terbuka dan pengguna yang boleh mengelola payroll.
- Mode Tabel/Kartu responsif tersimpan per halaman, dengan label periode, perusahaan, rentang tanggal, status, dan aksi.
- Otorisasi payroll, akses periode dalam scope, dan perilaku modal tambah/edit tidak berubah.
- Header menempatkan tombol gradient “Buat Baru” berikon kalender di kanan blok judul/deskripsi; ikon dekoratif di sisi kiri blok judul dihilangkan.
