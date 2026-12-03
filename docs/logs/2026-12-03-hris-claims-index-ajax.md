# 2026-12-03 - AJAX daftar klaim HRIS

## Perubahan

- Daftar kerja `/workspace/hris/claims` memakai handler tabel AJAX bersama untuk
  pencarian saat Terapkan/Enter, Reset, sorting, pilihan jumlah baris, dan pagination.
- Request `partial=1` mengembalikan fragmen tabel sebagai JSON; GET biasa tetap
  merender halaman lengkap dan query daftar tetap dibatasi policy pemohon.
- Fragmen AJAX dirender dari partial khusus yang hanya berisi tabel serta pagination;
  filter, header, tab, dan panel lain tidak disisipkan ulang.
- Reset memuat URL default dengan periode bulan berjalan dan 10 baris agar field
  tanggal, jumlah baris, sorting, tab aktif, checkbox, serta label multiselect mengikuti nilai default.
- Filter Jenis pengajuan hanya ditampilkan pada tab Semua; tab Reimbursement dan
  Cash Advance memakai tab aktif sebagai filter jenis dan mempertahankannya saat Reset/Terapkan.
- Overflow panel filter dan stacking context diperbaiki agar dropdown multiselect
  tetap terbuka penuh di atas kartu tabel.
- Grid tab Reimbursement pada desktop lebar memberi Nama/nomor ruang lebih besar,
  lalu meletakkan Periode dari dan Periode sampai dengan ukuran ringkas yang sama
  serta pilihan jumlah baris secara proporsional di baris kedua.
- Lebar kedua tanggal dan pilihan jumlah baris diringkas lagi secara proporsional.
- Respons AJAX tab Reimbursement menyertakan partial KPI yang dihitung dari query
  filter aktif; browser memperbarui isi KPI tanpa mengganti panel collapsible.
- Loading dan error ditampilkan pada kartu tabel, sementara query string serta
  browser history tetap mengikuti filter dan halaman aktif.
- Requirement daftar klaim dan checklist fitur diperbarui.

## Verifikasi

- `php -l` berhasil untuk controller.
- Build Vite berhasil.
- PHP lint controller, `php artisan view:cache`, build Vite, dan pengecekan layout
  dropdown/filter pada browser berhasil.
- Request AJAX pada tab Reimbursement mengembalikan `html` tabel dan `kpi_html`
  dari kriteria filter yang sama.

