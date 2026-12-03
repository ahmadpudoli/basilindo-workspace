# Daftar Hari Libur HRIS interaktif via AJAX

## Perubahan

- Filter Hari Libur menerapkan kata kunci, tahun, jenis, status, dan jumlah baris melalui handler AJAX tabel bersama.
- Sorting tanggal, nama, dan jenis serta pagination memperbarui tabel melalui `partial=1`; state filter dipertahankan di query string/browser history.
- Reset mengembalikan tahun aktif, status Aktif, sorting tanggal menaik, dan 10 baris.
- Respons parsial hanya memuat isi tabel/pagination. Loading dan error ditampilkan melalui state tabel global; GET biasa tetap merender halaman penuh.
- Aksi Edit dan Arsipkan menggunakan menu aksi global dan mempertahankan pemeriksaan policy.
- Requirement HRIS dan checklist fitur diperbarui.

## Verifikasi

- `php -l app/Modules/HRIS/Application/Services/HrisHolidayController.php` berhasil.
- `npm.cmd run build -- --configLoader runner --emptyOutDir false` berhasil; Vite memberi peringatan ukuran chunk PDF.
- Browser memverifikasi pencarian mengirim `partial=1`, menampilkan empty state tanpa reload, dan Reset mengembalikan kata kunci kosong, tahun aktif, status Aktif, serta 10 baris.
- Sorting tanggal mengirim request parsial dan memperbarui state URL. Loading ditutup dan error kosong setelah respons selesai.
- Menu aksi global dapat dibuka; item Ubah dan Arsipkan tampil sesuai permission pengguna.
- `git diff --check` berhasil. Test suite tidak dijalankan.

## Risiko tersisa

- Dataset lokal hanya memiliki dua hari libur, jadi pagination halaman kedua belum dapat diuji dengan tautan nyata.
