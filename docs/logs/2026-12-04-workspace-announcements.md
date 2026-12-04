# 2026-12-04 - Pengumuman Workspace

## Perubahan

- Menambahkan migration Core untuk pengumuman terjadwal dan status baca/sembunyikan per pengguna, beserta permission granular dan assignment ke role admin/super_admin.
- Menambahkan model, audience service, controller CRUD/arsip, jadwal, validasi, audit event metadata, endpoint state baca/sembunyikan, serta halaman riwayat dan pulihkan dari sembunyikan untuk pengumuman aktif.
- Menambahkan menu Pengaturan → Pengumuman, kartu dashboard dan modul-target di modul sesuai, serta form dan daftar admin dengan filter/pagination AJAX.
- Menambahkan requirement, keputusan audience/jadwal, pembaruan arsitektur, checklist, dan test feature.

## Verifikasi

- `php -l` berhasil untuk controller, service, model, migration dan test feature. `php artisan route:list` mengenali route admin dan state; `php artisan view:cache` berhasil.
- `node --check resources/js/app.js` berhasil. Vite mentransformasi 120 modul tetapi gagal menulis output/temp directory (`EPERM`) pada sandbox; asset production belum terbangun.
- Test feature belum dijalankan.
- Migration perlu dijalankan pada database testing/development sesuai prosedur; tidak memakai reset database.

## Risiko tersisa

- Pengumuman mendukung satu target audience per record pada rilis awal.
- Isi pengumuman berupa teks biasa; rich text sengaja tidak diaktifkan agar tidak menambah risiko HTML berbahaya.
