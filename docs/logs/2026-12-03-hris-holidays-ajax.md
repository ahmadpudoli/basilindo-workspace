# Daftar Hari Libur HRIS interaktif via AJAX

## Perubahan

- Filter Hari Libur menerapkan kata kunci, tahun, jenis, status, dan jumlah baris melalui handler AJAX tabel bersama.
- Sorting tanggal, nama, dan jenis serta pagination memperbarui tabel melalui `partial=1`; state filter dipertahankan di query string/browser history.
- Reset mengembalikan tahun aktif, status Aktif, sorting tanggal menaik, dan 10 baris.
- Respons parsial hanya memuat isi tabel/pagination. Loading dan error ditampilkan melalui state tabel global; GET biasa tetap merender halaman penuh.
- Aksi Edit dan Arsipkan menggunakan menu aksi global dan mempertahankan pemeriksaan policy.
- Panel filter memakai class compact global; lebar Kata kunci diperkecil, tombol diberi ruang proporsional agar tetap di dalam panel, dan padding atas dipadatkan.
- Padding vertikal filter global ditetapkan menjadi 17 px (+5 px dari nilai sebelumnya) dan diterapkan pada form filter daftar yang aktif; form filter khusus memakai modifier `.workspace-list-filter-form--contained`.
- Requirement HRIS dan checklist fitur diperbarui.

## Verifikasi

- `php -l app/Modules/HRIS/Application/Services/HrisHolidayController.php` berhasil.
- `npm.cmd run build -- --configLoader runner --emptyOutDir false` berhasil; Vite memberi peringatan ukuran chunk PDF.
- Browser memverifikasi pencarian mengirim `partial=1`, menampilkan empty state tanpa reload, dan Reset mengembalikan kata kunci kosong, tahun aktif, status Aktif, serta 10 baris.
- Sorting tanggal mengirim request parsial dan memperbarui state URL. Loading ditutup dan error kosong setelah respons selesai.
- Menu aksi global dapat dibuka; item Ubah dan Arsipkan tampil sesuai permission pengguna.
- `git diff --check` berhasil. Test suite tidak dijalankan.
- Browser desktop memverifikasi panel filter lebih ringkas (tinggi berkurang dari sekitar 78 px menjadi 58 px), kata kunci menjadi 243 px, dan kedua tombol berada di dalam batas panel.
- Audit view menambahkan class global pada form filter aktif yang belum menggunakannya; view arsip/nonaktif serta form pencarian kanban tidak diubah.

## Risiko tersisa

- Dataset lokal hanya memiliki dua hari libur, jadi pagination halaman kedua belum dapat diuji dengan tautan nyata.
