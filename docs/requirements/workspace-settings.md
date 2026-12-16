# Requirement: Modul Pengaturan Workspace

## Tujuan

Menyediakan satu modul administratif untuk mengatur modul aktif, akun pengguna,
role/permission, serta scope perusahaan yang berlaku lintas modul Workspace.

## Aturan akses

- Navigasi sidebar Pengaturan menempatkan Kesehatan Sistem, Identitas aplikasi, Modul aktif, dan Audit trail di grup `Pengaturan Sistem`.
- Pengguna & akses, Role & permission, Struktur organisasi, Master penomoran, dan Master wilayah berada dalam grup `Pengguna & Struktur`.
- Pengumuman, Integrasi Odoo, Queue & Job, dan Pengaturan HRIS tetap menjadi grup/menu sejajar di atas `Pengaturan Sistem`.
- Grup `Pengaturan Sistem` selalu dirender pada urutan terakhir di sidebar Pengaturan, termasuk saat sebagian item di dalamnya tidak tersedia karena permission.
- Item navigasi Pengumuman, Kelola pengumuman, Integrasi Odoo, Mapping Perusahaan, Log eksekusi job, Antrean email, Parameter HRIS, Workflow Approval, Struktur organisasi, Master penomoran, Kesehatan Sistem, dan Audit trail menggunakan ikon SVG berbeda yang sesuai konteks masing-masing.
- Ringkasan pengaturan, Queue & Job, Pengaturan HRIS, Role & permission, Pengaturan Sistem, dan Identitas aplikasi juga memiliki ikon SVG berbeda sesuai konteks menunya.

- Modul hanya muncul pada dashboard, launcher, dan sidebar untuk `super_admin` atau user yang memiliki permission `access_settings`.
- Pengaturan modul aktif berlaku global untuk Workspace; minimal satu modul bisnis harus aktif.
- Menu `Modul aktif` dan aksi penyimpanan memerlukan permission `access_settings` dan `manage_workspace_modules`.
- Menu Integrasi Odoo, Queue & Job, Master penomoran, dan master kategori reimbursement menampilkan permission granular di grup Core & Pengaturan pada Role dan Pengguna.
- Pengaturan Identitas aplikasi tersedia di Core dan menggunakan permission granular `manage_workspace_branding`.
- Halaman Kesehatan Sistem tersedia pada Core & Pengaturan dengan permission `view_system_health` dan aksi pemeriksaan dengan `test_system_connections`; pemeriksaan Redis dan MinIO melakukan operasi tulis/baca/hapus sementara.
- Setiap Parameter HRIS dapat ditandai aktif/nonaktif secara terpisah dari pengarsipan; parameter nonaktif tidak digunakan dalam resolusi bisnis dan filter daftar membedakan status aktif, nonaktif, dan diarsipkan.
- Permission lama `manage_numbering_rules`, bila masih ada pada role, dikelompokkan pada subgrup Master penomoran di Core & Pengaturan.
- Permission legacy tersebut harus dipetakan ke grup utama Core & Pengaturan pada form Role dan form Pengguna sebelum katalog subgrup diterapkan.
- Permission `manage_numbering_rules` hanya diberikan kepada role `admin` dan `super_admin`; migration granular mewariskan akses master penomoran tersebut sebagai permission view/create/update.
- Pengumuman dikelola pada subgrup Pengaturan melalui permission `view_announcements`, `create_announcements`, `update_announcements`, dan `delete_announcements`; detail audience dan jadwal mengikuti `requirements/workspace-announcements.md`.
- Permission integrasi dikelompokkan sebagai submodul `Integrasi Odoo` pada grup Core & Pengaturan.
- Modul bisnis yang dinonaktifkan tidak muncul pada dashboard/launcher dan shortcut `/workspace/{module}` ditolak.

## User dan data scope

- User adalah identitas shared Core yang dipakai semua modul.
- Admin dapat menetapkan role, permission tambahan langsung pada user, dan satu atau beberapa perusahaan yang boleh diakses user.
- Relasi user–company menjadi scope lintas modul; policy domain tetap menjadi enforcement terakhir.
- Relasi employee dengan tepat satu perusahaan akan dihubungkan ketika modul HRIS dan entitas employee tersedia. Itu berbeda dari company access scope yang boleh multi-company.

## Acceptance criteria

- Super admin dapat membuka `/workspace/settings` dan mengatur modul aktif.
- User dengan `access_settings` dapat membuka pengaturan tanpa menjadi super admin.
- User tanpa akses menerima 403 dan tidak melihat modul Pengaturan.
- User tanpa `manage_workspace_modules` menerima 403 ketika membuka atau menyimpan perubahan di halaman Modul aktif.
- Admin sistem dapat memeriksa database, Redis, MinIO, seluruh worker group yang memiliki job, dan scheduler; exception dan credential tidak ditampilkan.
- User dapat memiliki role, direct permission tambahan, dan scope LTN serta Legospay.
- Filter pengguna menampilkan Role dengan floating label dan tombol Reset/Terapkan sejajar vertikal dengan seluruh kontrol filter.
- Perubahan scope tersimpan pada shared `company_user` dan dipakai policy modul.
