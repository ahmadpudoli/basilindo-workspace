# Penundaan fitur Epic Project Management

## Perubahan

- Menghapus Epic dari navigasi, dashboard, dan ringkasan detail project.
- Mengeluarkan `epics` dari daftar resource yang diizinkan pada seluruh route CRUD Project Management.
- Menghapus Epic dari resource registry controller dan form resource yang masih aktif.
- Mempertahankan tabel dan data Epic untuk kemungkinan aktivasi kembali.

## Verifikasi

- Route list dan request langsung ke URL Epic diperiksa untuk memastikan route tidak terdaftar dan mengembalikan 404.
- Memastikan route resource Project, Tugas, Catatan, status/prioritas, Komentar, dan Notifikasi tetap ada.

## Risiko tersisa

- Relasi dan data Epic tetap tersimpan, tetapi pengguna tidak dapat mengelola atau membuka resource Epic sampai route diaktifkan kembali.
