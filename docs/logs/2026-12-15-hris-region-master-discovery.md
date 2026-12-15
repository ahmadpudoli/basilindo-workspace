# Master wilayah Indonesia HRIS — discovery

Tanggal: 2026-12-15

## Temuan

- Workbook memiliki sheet Provinsi (38 data), Kabupaten Kota (514), Kecamatan (7.277), dan Kelurahan (83.763), serta kode pos.
- Metadata workbook menyebut sumber nomor.net serta Kepmendagri RI No. 100.1.1-6117 Tahun 2022 dan Permendagri RI No. 58 Tahun 2021. Karena versinya 2024, file ini perlu diperlakukan sebagai snapshot historis dan dibandingkan dengan sumber resmi terbaru sebelum digunakan sebagai data mutakhir.
- HRIS menggunakan koneksi PostgreSQL ber-prefix tersendiri. Referensi master bersama sebaiknya berada pada shared Core; validasi antar domain dilakukan di service.
- Sudah ditambahkan requirement dan draft keputusan. Implementasi schema, importer, permission, halaman kelola, dan integrasi biodata belum dilakukan.

## Verifikasi

- Workbook berhasil dibaca melalui PhpSpreadsheet yang sudah tersedia di dependency lockfile.
- Tidak dijalankan test atau perubahan database.

## Risiko / tindak lanjut

- Validasi kode pos terhadap sumber Pos Indonesia dan rekonsiliasi kode wilayah terhadap rilis Kemendagri terbaru masih diperlukan.
- Acceptance criteria mensyaratkan importer, CRUD berizin, dan dropdown alamat berjenjang; seluruhnya masih belum diimplementasikan.
