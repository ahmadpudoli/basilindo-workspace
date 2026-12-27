# 2026-12-24 — Audit retensi fitur Arsipkan

- Memeriksa aksi Arsipkan pada modul Core, Company, Document Management, dan HRIS sampai ke endpoint, model, dan mekanisme penyimpanan.
- Menemukan arsip pengguna menjalankan hard delete karena model `User` tidak menggunakan `SoftDeletes` dan tabel tidak memiliki `deleted_at`. Menambahkan migration incremental, trait `SoftDeletes`, filter arsip, serta pemulihan berizin. Migration kompatibilitas dijalankan sebelum migration lama yang membaca model `User`.
- Pemeriksaan lanjutan menemukan role `admin` belum memiliki permission `restore_user`, sehingga popup dapat tampil tanpa item Pulihkan. Menambahkan permission dan grant untuk role `admin`/`super_admin` serta feature test render menu arsip.
- Menemukan endpoint tipe dokumen menghapus record ketika tidak memiliki dokumen, padahal event audit dicatat sebagai arsip. Endpoint kini mengubah `is_active` menjadi `false`, termasuk untuk tipe yang sudah digunakan, sehingga relasi dokumen terjaga.
- Opsi Arsipkan lainnya menggunakan status domain atau soft delete; tidak ditemukan aksi UI Arsipkan lain yang menjalankan hard delete.
- Menambahkan feature test untuk soft delete dan pemulihan user serta retensi tipe dokumen yang sudah digunakan.
- Migration incremental diterapkan pada database test `db_workspace_test`; tidak memakai reset database.
- `php artisan test tests/Feature/UserAccountStatusTest.php tests/Feature/DocumentTypeFormViewTest.php`: 11 test lulus, 52 assertion.
- Setelah grant permission `restore_user`, `php artisan test tests/Feature/UserAccountStatusTest.php`: 5 test lulus, 20 assertion, termasuk visibilitas menu Pulihkan bagi admin.
- Pest menampilkan warning bahwa file result cache di `workspace/vendor` tidak bisa ditulis; test tetap selesai dengan status lulus.
