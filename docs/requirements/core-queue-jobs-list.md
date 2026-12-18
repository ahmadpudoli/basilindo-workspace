# Requirement daftar Queue & Job Core

## Tujuan

Admin dapat memantau status dan riwayat eksekusi job, mencari log, serta membuka detail atau mengantrekan ulang job gagal sesuai permission.

## Acceptance criteria

- Filter keyword, queue, status, rentang tanggal, jumlah baris, Reset, sorting, dan pagination memakai request AJAX tanpa reload penuh.
- Filter tanggal menggunakan komponen bersama `[data-workspace-date-range]` dengan dua nilai tersembunyi `from` dan `until`; Reset mengosongkan rentang dan memulihkan label pemicu.
- Tombol Reset dan Terapkan memakai grup aksi global `.workspace-filter-actions` dan `.workspace-filter-apply` dengan style tombol standar Workspace.
- Search/filter hanya berjalan saat Terapkan atau Enter; Reset segera memuat nilai default melalui AJAX.
- Endpoint `partial=1` mengembalikan `{ "html": "..." }`; GET biasa tetap menjadi fallback.
- URL query string, browser history, dan state filter/sort disinkronkan; tombol back/forward memulihkan daftar.
- Loading tampil pada kartu tabel selama request; pesan error tampil bila request gagal dan request lama dibatalkan saat request baru dimulai.
- Kartu status tetap dapat memfilter tabel melalui AJAX dan pilihan status aktif tersinkron dengan hasil.
- Aksi baris memakai popup menu global. Detail tersedia untuk pengguna yang berhak melihat log; retry hanya untuk job gagal terminal dengan permission `retry_queue_jobs`, serta meminta konfirmasi.
- Mode Tabel/Kartu tersimpan per halaman. Kartu responsif dengan label untuk nama/ID job, queue, status, waktu, percobaan, dan aksi.
- Mode Kartu menata label dan nilai sejajar secara compact, memakai garis pemisah penuh sepanjang kartu, dan menjaga aksi tetap satu baris pada layar perangkat.
- Panel tabel membatasi lebar ke kontainer/viewport pada perangkat kecil; jika kolom tabel membutuhkan ruang ekstra, scroll horizontal hanya terjadi di dalam panel tabel.
- Lebar kolom tabel memiliki ukuran minimum yang cukup untuk isi; ID job panjang membungkus di dalam kolom dan tidak menimpa kolom tetangga.
- Sel body `.workspace-data-table` membungkus teks panjang di dalam kolom sehingga tidak menimpa kolom sebelahnya.
- Authorization, validasi filter, sanitasi output, dan aturan retry existing tetap berlaku.
