# 2026-12-17 — Kunci role super_admin

- Role `super_admin` tidak menampilkan popup aksi pada daftar; kolom aksi menampilkan status `Terkunci`.
- Role policy menolak update dan delete untuk `super_admin`, termasuk saat aktor adalah super admin.
- Halaman edit role memakai permission `update`; endpoint update/delete tetap melewati policy dan menolak perubahan role sistem.
- Requirement dan checklist diperbarui.
- Verifikasi: `git diff --check` berhasil. Test dan pemeriksaan browser tidak dijalankan.
