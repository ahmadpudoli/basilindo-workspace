# Ringkasan Lembur HRIS interaktif via AJAX

## Perubahan

- Filter ringkasan lembur memakai handler tabel AJAX bersama Workspace. Kata kunci diterapkan setelah submit Terapkan atau Enter.
- Pagination dan sorting memperbarui isi tabel melalui request `partial=1`; state disimpan di query string dan browser history.
- Respons parsial menyertakan fragmen KPI, sehingga angka ringkasan ikut dihitung ulang menggunakan filter aktif.
- Reset mengembalikan filter ke tanggal default sesuai tab, halaman pertama, sorting default, dan 10 baris.
- Loading tampil di kartu tabel dan kegagalan request ditampilkan di panel filter. GET biasa tetap merender halaman penuh.
- Ikhtisar kini menampilkan jumlah proses, jumlah pengajuan disetujui beserta durasinya, dan jumlah pengajuan ditolak beserta durasinya. Warna proses kuning, disetujui hijau, dan ditolak merah; empat KPI tersusun dalam grid responsif.
- KPI Total pengajuan dan Masih diproses juga menampilkan total durasi rincian lembur sesuai rentang tanggal dan filter yang aktif.
- Pada mobile, panel Filter yang sedang memuat dropdown multiselect menaikkan layer dan menampilkan overflow agar menu Status/Perusahaan tidak terpotong.
- Acceptance criteria dan checklist fitur diperbarui.

## Verifikasi

- `php -l app/Modules/HRIS/Application/Services/HrisOperationsController.php` berhasil.
- `npm.cmd run build -- --configLoader runner --emptyOutDir false` berhasil; Vite memberi peringatan ukuran chunk PDF.
- Browser memverifikasi submit pencarian di tab Per pengajuan mengirim `partial=1`, memperbarui empty state/KPI dan URL tanpa navigasi penuh, lalu menutup loading.
- Browser memverifikasi Reset mengembalikan tanggal, sorting, dan jumlah baris default, serta tab Rekap per karyawan juga memperbarui tabel dan KPI melalui request parsial.
- Browser memverifikasi empat KPI pada lebar desktop dan mobile; nilai proses amber, disetujui hijau dengan jumlah dan durasi, serta ditolak merah dengan jumlah dan durasi. Filter status yang diterapkan melalui AJAX juga memperbarui semua KPI.
- Browser desktop memverifikasi Total pengajuan 6 dengan durasi 31j 0m dan Masih diproses 2 dengan durasi 8j 0m; nilai disetujui 4 / 23j 0m dan ditolak 0 / 0j 0m tetap sesuai.
- Browser mobile memverifikasi dropdown Status tampil utuh melampaui batas panel Filter yang terbuka; menu tidak lagi terpotong dan panel kembali membatasi overflow setelah dropdown ditutup.
- `git diff --check` berhasil. Test suite tidak dijalankan.

## Risiko tersisa

- Data lokal hanya memiliki enam pengajuan sehingga pagination halaman kedua tidak dapat diuji dengan tautan nyata. Perlu verifikasi pagination saat dataset memiliki lebih dari sepuluh baris.
- Console browser menampilkan kegagalan koneksi WebSocket Vite dev server (`127.0.0.1:5173`); request AJAX aplikasi berhasil dan pesan tidak terkait handler tabel.
