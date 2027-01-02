# Penamaan Tugas dan penghapusan menu Notifikasi Project Management

## Perubahan

- Mengganti label Ticket yang tampil kepada pengguna menjadi Tugas pada navigasi, ringkasan, daftar/form, papan, timeline, detail project, kontribusi, status, prioritas, komentar, pesan import, dan template tugas.
- Menghapus item Notifikasi dari navigasi Project Management.
- Mempertahankan notifikasi global Workspace serta identifier teknis `ticket` dan route/resource yang sudah ada.
- Tidak membuat migration atau mengubah struktur database.

## Verifikasi

- Meninjau daftar referensi istilah pada layout dan view Project Management.
- Memastikan menu Notifikasi Project Management dihapus sementara tombol notifikasi global tetap ada di layout utama.
- Memastikan route, permission, class, dan nama kolom internal tetap dipertahankan.

## Risiko tersisa

- Resource notifikasi Project Management dan route backend tetap tersedia, tetapi tidak lagi ditautkan dari menu. Penghapusan backend dapat diputuskan terpisah jika memang dibutuhkan.
