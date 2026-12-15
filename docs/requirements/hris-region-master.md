# Requirement master wilayah Indonesia HRIS

## Tujuan

Menyediakan referensi wilayah Indonesia yang dikelola di Workspace untuk biodata karyawan. Master memuat provinsi, kabupaten/kota, kecamatan, desa/kelurahan, dan kode pos; pemilihan alamat mengikuti hierarki induk.

## Sumber dan batasan

- Kandidat sumber alamat: `Daftar-Kode-Wilayah-dan-Kode-Pos-Seluruh-Indonesia-2024.xlsx`; metadata workbook menyebut nomor.net, Kepmendagri 2022 dan Permendagri 2021.
- `wilayah_penduduk.sql` merujuk Kepmendagri 300.2.2-2138 Tahun 2025 dan berisi provinsi serta kabupaten/kota, tetapi bukan kecamatan/desa/kode pos.
- Sumber 2025 menjadi acuan kode administratif setelah lampiran dan perubahan 2025 diverifikasi. Workbook 2024 adalah kandidat tingkat bawah dan kode pos, bukan kebenaran otomatis. Setiap impor mencatat sumber, versi/tanggal efektif, status validasi, dan batch.
- Kode wilayah dan kode pos disimpan sebagai teks agar nol awal dan format tetap terjaga.
- Perubahan data bersifat incremental dan dapat ditelusuri; data yang sudah direferensikan tidak dihapus permanen.

## Acceptance criteria

1. Master menyimpan hierarki provinsi > kabupaten/kota > kecamatan > desa/kelurahan dengan kode wilayah dan satu atau lebih kode pos.
2. Admin berizin dapat mencari, memfilter berdasarkan tingkat/induk/status, melihat, menambah, mengubah, dan menonaktifkan data melalui halaman Pengaturan HRIS.
3. Perubahan kode/nama yang sudah dipakai oleh alamat karyawan tidak menghilangkan referensi; penghapusan permanen tidak tersedia.
4. Impor workbook idempotent, mendukung dry-run, memvalidasi struktur/duplikasi/induk, mempertahankan nol awal, dan memberi ringkasan jumlah dibuat/diubah/dilewati/gagal.
4a. Rekonsiliasi lintas versi mencatat alias kode lama-ke-baru, termasuk perubahan wilayah Papua; data yang belum tervalidasi dikarantina dan tidak otomatis diaktifkan.
5. Master dapat dipakai untuk dropdown alamat berjenjang pada biodata karyawan; endpoint hanya mengembalikan wilayah aktif pada tingkat yang diminta dan sesuai parent.
6. Akses kelola master memakai permission granular dan pemeriksaan server-side; super_admin mendapat akses melalui mekanisme role yang ada.
7. Daftar mengikuti tabel global Workspace, filter/pagination/sorting AJAX serta pilihan 10/25/50/100.

## Catatan implementasi

Impor awal berupa perintah Artisan agar file besar (lebih dari 83 ribu baris) tidak diproses di request web. Admin UI tetap menjadi sarana pengelolaan setelah data masuk. Biodata karyawan menyimpan kode referensi, bukan salinan nama wilayah.

## Status implementasi (2026-12-15)

- Rekonsiliasi mencocokkan semua 38 provinsi dan 514 kabupaten/kota dari SQL dengan workbook; rincian padanan dan pengecualian tercatat pada `logs/2026-12-15-hris-region-master-reconciliation.md`.
- SQL digunakan sebagai acuan terbaru untuk tingkat provinsi dan kabupaten/kota. Papua Barat Daya menggunakan kode 96 dari SQL; kode workbook yang konflik dan kode kabupaten/kota lama dicatat sebagai alias.
- Workbook menjadi sumber kecamatan, desa/kelurahan, dan kode pos. Impor lokal berisi 38 provinsi, 514 kabupaten/kota, 7.277 kecamatan, 83.763 desa/kelurahan, serta 83.763 kode pos.
- Halaman Pengaturan HRIS menyediakan pencarian, filter, pagination, penambahan/perubahan nama, arsip/pemulihan, dan pengelolaan kode pos. Biodata mandiri menyediakan kontak darurat dan alamat berjenjang.
- Kode pos dan tingkat bawah bersumber dari workbook 2024; data perlu pemutakhiran sumber berkala.
- Pemeriksaan metadata panjang kolom migration harus aman bila driver tidak mengembalikan properti `length`; ekspansi kolom lama tetap ditangani migration incremental berikutnya.
- Migration `000008` menyertakan baseline seed yang versioned dan menambahkan master wilayah ke setiap environment lewat `php artisan migrate --force`; deploy tidak perlu menyalin ulang file SQL/XLSX. Importer Artisan tetap digunakan untuk pembaruan dataset di masa depan.
