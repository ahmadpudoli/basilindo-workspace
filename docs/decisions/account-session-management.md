# Banyak sesi dan pencabutan mandiri sesi akun

**Tanggal:** 2026-12-08

## Keputusan

- Satu akun boleh aktif pada beberapa perangkat sekaligus; login baru tidak mencabut sesi lain.
- Pengguna mengelola sesi sendiri melalui bagian paling bawah Pengaturan Akun, setelah Preferensi Notifikasi.
- Pengguna dapat mencabut sesi tertentu atau semua sesi lain, dengan sesi saat ini selalu dipertahankan.
- Daftar dan pencabutan memakai tabel session Laravel sesuai koneksi/table pada konfigurasi session. Fitur tersedia saat `SESSION_DRIVER=database`.
- Metadata audit hanya mencatat jenis aksi dan jumlah sesi yang dicabut; session ID tidak disimpan. Konteks request mengikuti AuditLogger.

## Alternatif

- Satu sesi per akun dipertimbangkan, tetapi ditolak karena menyulitkan pengguna yang sah memakai beberapa perangkat.
- Dukungan semua session driver tidak dibuat karena file/cache driver tidak menyediakan daftar sesi user yang konsisten melalui tabel standar.
