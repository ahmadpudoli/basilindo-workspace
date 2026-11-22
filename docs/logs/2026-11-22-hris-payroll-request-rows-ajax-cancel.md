# Log pekerjaan — pengajuan payroll, pembatalan, dan AJAX

## Perubahan

- Daftar lembur belum dicatat kini dipaginasi per pengajuan lembur, dengan checkbox per pengajuan dan panel expand untuk melihat rincian tanggal, jam, uraian, kategori, serta durasi.
- Pencatatan pengajuan menyimpan seluruh entry yang masih eligible secara atomik.
- Daftar tercatat menyediakan pembatalan per entry. Pembatalan hanya diizinkan pada periode terbuka, menghapus register pencatatan agar entry kembali eligible, dan menulis event audit berisi ID terkait.
- Filter, pengurutan, reset, pagination, perubahan jumlah baris, pencatatan, dan pembatalan pada kedua tabel memakai handler AJAX Workspace dan memperbarui kedua tabel tanpa reload halaman.

## Verifikasi

- Pemeriksaan statis source controller, service, route, Blade, dan handler AJAX dilakukan.
- Test/build tidak dijalankan pada sesi ini.

## Batas

- Pembatalan dikunci ketika periode tertutup; Finance perlu membuka kembali periode sebelum membatalkan pencatatan.
