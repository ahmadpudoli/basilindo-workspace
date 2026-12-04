# 2026-12-04 - Audience multiselect dan Summernote Pengumuman

## Perubahan

- Menambahkan tabel relasi audience dengan backfill target tunggal lama; kolom lama tetap dipertahankan dan rollback tidak menghapus data target.
- Form menggunakan kategori audience Semua pengguna/Perusahaan/Role/Modul. Target perusahaan, role, dan modul memakai searchable dropdown multiselect dan menyimpan beberapa pilihan dalam satu kategori.
- Tinggi area ketik Summernote disetel ke 130 px agar keseluruhan editor mendekati tinggi pada referensi visual.
- Dropdown target multiselect ditampilkan di bawah field; overflow kartu form dibuka agar panel dropdown tidak terpotong.
- Item popup aksi tabel ditandai sebagai dropdown item, dengan tile ikon edit/arsip kontekstual agar memakai style menu aksi global.
- Picker tanggal dan tanggal-waktu global ditambahkan dengan locale `id-ID`, kalender Senin–Minggu, pilihan waktu 24 jam, label Indonesia, validasi required pada kontrol terlihat, dan nilai ISO tersembunyi tetap memakai nama field semula.
- Tampilan waktu pada field locale Indonesia memakai pemisah titik dua dalam format `HH:mm`.
- Kontrol jam/menit date-time picker langsung menyinkronkan perubahan ke field tampak dan payload form.
- Jadwal pengumuman mengikuti konvensi pengajuan lembur: disimpan dan dibandingkan sebagai waktu lokal `Asia/Jakarta` pada kolom `timestamp` tanpa zona.
- Migration incremental baru mengubah tipe kolom jadwal, audit, dan state dari `timestamptz` ke `timestamp`, sambil mengonversi jadwal lama ke jam lokal dan mempertahankan angka jam timestamp audit.
- Perbaikan dashboard: closure eager load relasi `userStates` tidak lagi mengunci parameter ke `Eloquent\Builder`, karena Laravel memasok objek relasi `HasMany` pada constraint eager load. Perbaikan yang sama diterapkan ke eager load pada riwayat.
- Toolbar Summernote Pengumuman menambahkan palet warna teks/highlight; sanitizer mengizinkan span dengan properti `color` dan `background-color` hanya untuk nilai warna CSS aman.
- Sanitizer menormalisasi markup legacy `<font color>` yang dihasilkan perintah warna browser menjadi span aman agar warna tidak hilang setelah simpan dan buka kembali.
- Halaman Kesehatan Sistem mendapatkan aksi uji Web Push langsung ke subscription aktif milik `admin@basilindo.co.id`, memakai pesan persis `Pesan test notifikasi`; otorisasi diagnostic dan throttle diterapkan, status accepted/skipped/failed ditampilkan tanpa mengklaim push terlihat pada perangkat.
- Perbaikan error saat POST Web Push test: hasil pengiriman kini dikembalikan service bersama yang dipakai job dan controller, bukan mengandalkan nilai balik `dispatchSync()` yang berupa ID job integer.
- Tampilan Kesehatan Sistem diperbarui dengan panel uji Web Push dan kartu status bergradien, tombol berikon dengan state interaksi, serta tombol Uji Semua Koneksi terpusat tepat di bawah panel Web Push.
- Tombol Web Push dan diagnostik koneksi diperbesar; keduanya mengirim POST AJAX dan memperbarui partial hasil tanpa reload, dengan indikator proses serta pesan error.
- Root dokumen menggunakan tag locale BCP 47 `id-ID` saat locale aplikasi `id`; requirement tanggal/waktu dan checklist diperbarui.
- `node --check resources/js/app.js`, `php -l resources/views/layouts/app.blade.php`, dan build Vite berhasil; bundler masih memberi peringatan chunk PDF di atas 500 kB. Verifikasi browser dan lintas perangkat belum dilakukan.
- Service visibility dan riwayat mencocokkan salah satu target yang dipilih; target modul tetap dibatasi ke modul yang dapat diakses pengguna.
- Isi pengumuman memakai Summernote dengan toolbar terbatas. Sanitizer server mengizinkan format teks, daftar, dan tautan aman; form, dashboard, riwayat, dan daftar admin menangani HTML sebagai rich text yang sudah disanitasi.
- Requirement, keputusan arsitektur, dan checklist diperbarui.

## Verifikasi

- `php -l` pada controller, service, model, sanitizer, dan migration berhasil.
- `php -l` pada `AnnouncementVisibility.php` dan `git diff --check` berhasil setelah perbaikan closure eager load.
- Database dev sebelumnya menunjukkan 1 pengumuman dan 0 state baca/sembunyi. Migration `2026_12_04_000003_change_announcement_timestamps_to_local` berhasil diterapkan; verifikasi schema memastikan semua kolom waktu kedua tabel kini `timestamp without time zone` dan jumlah data tidak berubah.
- `node --check workspace/resources/js/app.js` berhasil.
- `git diff --check` berhasil.
- `npm.cmd run build` berhasil setelah proses build diizinkan menulis file temporary Vite; Vite menampilkan peringatan bahwa chunk utama melebihi 500 kB.
- Migration database, test suite, dan verifikasi browser belum dijalankan.
