# Penghapusan permission Epic dari role dan pengguna

## Perubahan

- Menghapus lima permission Epic dari grup assignment permission.
- Menambahkan migration incremental untuk melepas grant dari role dan pengguna, lalu menghapus entri permission dari katalog Core.
- Mempertahankan tabel, record, model, dan relasi Epic; hanya permission yang dihapus.
- Migration dijalankan pada database development lokal; verifikasi menemukan 0 permission Epic, 0 grant role, dan 0 grant pengguna.
- Cache permission Spatie direset setelah pembersihan agar grant lama tidak tertinggal di runtime.

## Verifikasi

- Memastikan migration menargetkan lima nama permission Epic saja dan memeriksa keberadaan tabel sebelum menghapus grant.
- Memastikan form role dan pengguna menyaring permission Epic dari grup Project Management.
- Menjalankan `php artisan migrate` hanya untuk migration penghapusan permission Epic pada `APP_ENV=local`.

## Risiko tersisa

- Rollback migration akan mengembalikan definisi permission, tetapi tidak memulihkan grant role/pengguna yang telah dihapus. Grant tersebut sengaja dibersihkan karena aplikasi belum live.
