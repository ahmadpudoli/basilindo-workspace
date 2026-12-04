# 2026-12-04 - Rapikan grup navigasi Pengaturan

## Perubahan

- Kesehatan Sistem, Identitas aplikasi, dan Modul aktif dikelompokkan dalam `Pengaturan Sistem`.
- Pengguna & akses, Role & permission, Struktur organisasi, dan Master penomoran dikelompokkan dalam `Pengguna & Struktur`.
- Pengumuman, Integrasi Odoo, Queue & Job, Pengaturan HRIS, dan Audit trail tetap menjadi item/grup sejajar.
- Kondisi permission tiap menu dipertahankan.

## Verifikasi

- `git diff --check` berhasil.
- `php artisan view:cache` belum berhasil karena proses PHP tidak dapat menulis/mengganti file cache Blade pada folder temporary/compiled yang dikonfigurasi; percobaan dengan folder compiled di dalam workspace juga dibatasi izin file. Tidak ada verifikasi browser.
