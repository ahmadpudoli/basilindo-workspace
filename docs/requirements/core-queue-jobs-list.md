# Requirement daftar Queue & Job Core

## Tujuan

Admin dapat memantau status dan riwayat eksekusi job, mencari log, serta membuka detail atau mengantrekan ulang job gagal sesuai permission.

## Acceptance criteria

- Filter keyword, queue, status, rentang tanggal, jumlah baris, Reset, sorting, dan pagination memakai request AJAX tanpa reload penuh.
- Search/filter hanya berjalan saat Terapkan atau Enter; Reset segera memuat nilai default melalui AJAX.
- Endpoint `partial=1` mengembalikan `{ "html": "..." }`; GET biasa tetap menjadi fallback.
- URL query string, browser history, dan state filter/sort disinkronkan; tombol back/forward memulihkan daftar.
- Loading tampil pada kartu tabel selama request; pesan error tampil bila request gagal dan request lama dibatalkan saat request baru dimulai.
- Kartu status tetap dapat memfilter tabel melalui AJAX dan pilihan status aktif tersinkron dengan hasil.
- Aksi baris memakai popup menu global. Detail tersedia untuk pengguna yang berhak melihat log; retry hanya untuk job gagal terminal dengan permission `retry_queue_jobs`, serta meminta konfirmasi.
- Mode Tabel/Kartu tersimpan per halaman. Kartu responsif dengan label untuk nama/ID job, queue, status, waktu, percobaan, dan aksi.
- Authorization, validasi filter, sanitasi output, dan aturan retry existing tetap berlaku.
