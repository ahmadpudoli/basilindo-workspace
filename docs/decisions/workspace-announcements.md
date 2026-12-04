# Keputusan: pengumuman Workspace berada di Core

- Pengumuman dimiliki Core karena dapat menjangkau pengguna lintas modul dan memakai identitas, role, perusahaan, serta navigasi bersama.
- Admin mengelolanya dari subgrup Pengaturan → Pengumuman agar struktur menu konsisten dengan Integrasi Odoo, Queue & Job, serta Pengaturan HRIS.
- Pengumuman seluruh Workspace, perusahaan, atau role tampil di launcher dashboard. Halaman modul hanya menampilkan pengumuman yang secara khusus ditargetkan ke modul tersebut; halaman riwayat hanya menampilkan catatan personal dan tidak memuat kartu aktif dari layout.
- Pengumuman memiliki jadwal mulai dan akhir opsional. Admin dapat mengarsipkan kapan saja; status baca/sembunyikan bersifat per pengguna.
- Input `datetime-local`, jadwal tayang, dan timestamp audit pengumuman menggunakan waktu lokal `APP_TIMEZONE` (saat ini `Asia/Jakarta`) pada kolom PostgreSQL `timestamp without time zone`, sama seperti pengajuan lembur HRIS. Migration incremental mengonversi kolom lama; jadwal tayang lama dikonversi dari instant ke Asia/Jakarta, sedangkan timestamp audit mempertahankan nilai jam yang sudah tersimpan.
- Sasaran pengumuman terdiri dari tiga dimensi independen: pengguna (semua atau role), lokasi (dashboard atau modul), dan perusahaan (semua atau perusahaan tertentu). Filter aktif digabung dengan logika AND; beberapa pilihan dalam satu multiselect digabung dengan logika OR.
- Target disimpan pada tabel relasi incremental agar daftar dapat diperluas tanpa mengandalkan nilai tunggal. Kolom target tunggal lama dipertahankan dan dibackfill untuk kompatibilitas; rollback tidak menghapus target maupun pengumuman.
- Isi pengumuman memakai Summernote karena asetnya sudah tersedia di Workspace. Toolbar dibatasi ke format teks, daftar, dan tautan; HTML disanitasi dengan allowlist di server dan disanitasi lagi ketika dirender.
