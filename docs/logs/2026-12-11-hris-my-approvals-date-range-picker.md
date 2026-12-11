# Date range picker Pengajuan Saya HRIS — 2026-12-11

## Perubahan

- Menggunakan `daterangepicker@4.0.2` dengan versi exact dan file JavaScript/CSS dibundel lokal melalui Vite; tidak memakai CDN atau menambah jQuery/Moment.
- Mengganti kalender buatan sendiri dengan kalender dua bulan, preset Hari Ini, Kemarin, 7/30 Hari Terakhir, Bulan Ini, Bulan Lalu, dan Rentang Kustom.
- Mempertahankan Bulan Ini sebagai default; aksi Terapkan memperbarui filter lewat AJAX, dan reset/back-forward menyinkronkan ulang tampilan picker dari query string.
- Picker hanya memilih tanggal, tanpa komponen waktu. Browser hanya memasok parameter; controller tetap memvalidasi periode, format tanggal custom, dan urutan rentang sebelum query.
- Filter baru dikirim dari event `apply` picker; membatalkan atau menutup kalender mengembalikan tampilan ke rentang yang sudah diterapkan.
- Perbaikan responsif: panel filter mobile membuka overflow saat picker tampil, dan tinggi popover dibatasi dengan scroll internal agar kalender tidak terpotong kartu/viewport.
- Mode mobile kini memakai satu kalender dengan navigasi bulan sehingga popover lebih pendek; desktop tetap menampilkan kalender ganda.
- Posisi popover mobile dipusatkan pada field dengan lebar maksimal `100vw - 32px`, menjaga jarak minimum 16px dari tepi layar.
- Tabel Pengajuan Saya menyediakan toggle Tabel/Kartu di mobile. Default tabel memanjang dengan scroll horizontal; pilihan disimpan di local storage browser dan kartu memakai label per kolom.
- Badge keterlibatan pada mode tabel membungkus teks dalam lebar sel sehingga tidak bertumpuk dengan kolom pengajuan.
- Lebar kolom mobile diatur eksplisit agar jarak antara tanggal pengajuan dan tombol Aksi tidak berlebihan.
- Perbaikan preset mencocokkan tanggal terpilih dengan rentang preset sebelum membentuk request, sehingga Bulan Lalu tidak jatuh ke default Bulan Ini. Sudut bawah panel filter mobile kembali membulat.
- Input dan hidden filter mempertahankan rentang tertunda setelah popover ditutup; Terapkan mengirimkannya, Batal mengembalikan rentang sebelumnya. Header mobile memakai radius yang terlihat saat collapsed maupun expanded.
- Filter berdasarkan tanggal pengajuan efektif tetap berlaku konsisten pada jumlah tab, KPI, dan tabel.

## Verifikasi

- `npm.cmd run build` berhasil; Vite memberi peringatan chunk besar pada asset PDF yang sudah ada.
- `php -l` pada controller, `php artisan view:cache`, `node --check resources/js/app.js`, dan `git diff --check` berhasil.
- Audit dependency sesudah pemasangan melaporkan dua temuan high pada dependency proyek yang sudah ada (Vite dan follow-redirects/Axios); tidak menjalankan perbaikan massal karena berada di luar perubahan picker.
- Test aplikasi tidak dijalankan.
