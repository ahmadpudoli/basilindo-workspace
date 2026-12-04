# 2026-12-04 - Kelompokkan permission Pengumuman

## Perubahan

- `view_announcements`, `create_announcements`, `update_announcements`, dan `delete_announcements` dipetakan ke subgrup `Pengumuman` di bawah `Core & Pengaturan`.
- Karena assignment role dan permission tambahan pengguna memakai partial yang sama, pemetaan berlaku konsisten pada keduanya.
- Requirement dan checklist diperbarui.

## Verifikasi

- `git diff --check` berhasil.
- Test/browser belum dijalankan.
