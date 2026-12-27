# 2026-12-24 — Status akun pengguna Core

- Menambahkan kolom `is_active` incremental dengan default Aktif untuk menjaga semua akun lama tetap dapat digunakan.
- Form dan daftar pengguna mendukung status Aktif/Tidak Aktif beserta filter status.
- Login menolak akun tidak aktif; middleware mengakhiri sesi yang masih aktif setelah status dinonaktifkan.
- Policy `UserPolicy` yang sudah ada tetap mengunci akun sistem dan akun ber-role `super_admin` dari edit/arsip.
- Menambahkan feature test untuk login nonaktif, penghentian sesi, serta proteksi super admin.
- Verifikasi test belum dijalankan.
