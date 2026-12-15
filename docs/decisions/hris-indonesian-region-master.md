# Keputusan master wilayah Indonesia HRIS

- **Status:** Accepted — 2026-12-15.
- Simpan kode wilayah sebagai teks di master hierarkis bersama; pisahkan kode pos karena beberapa kode pos dapat berhubungan dengan wilayah administratif.
- Biodata HRIS menyimpan kode kelurahan/desa sebagai referensi. Nama alamat ditampilkan dari relasi master dan pilihan UI berjenjang.
- Untuk rekonsiliasi awal, `wilayah_penduduk.sql` menjadi acuan kode/nama provinsi dan kabupaten/kota, sementara workbook 2024 mengisi kecamatan, desa/kelurahan, serta kode pos. Papua Barat Daya memakai kode 96 dari SQL; kode workbook yang konflik dicatat sebagai alias, bukan wilayah kedua.
- Workbook lower-level tetap baseline historis. Pemilik data perlu memasok workbook resmi yang lebih baru untuk memperbarui kecamatan, desa/kelurahan, dan kode pos.
- Impor dilakukan lewat Artisan CLI yang aman diulang, memiliki `--dry-run`, pemeriksaan struktur/duplikasi/parent, dan ringkasan. File 83 ribu baris tidak diproses pada request browser.
- Data yang tidak muncul dalam impor berikutnya dinonaktifkan, tidak dihapus. Master tidak mengandalkan layanan wilayah eksternal pada saat form dipakai.
