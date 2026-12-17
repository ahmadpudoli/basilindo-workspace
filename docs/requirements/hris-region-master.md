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
7. Daftar mengikuti tabel global Workspace; filter, Reset, sorting, perubahan jumlah baris, dan pagination memperbarui data melalui AJAX tanpa reload, dengan loading dan error state serta state URL/history yang tetap sinkron. Delegasi pagination tetap berfungsi meski kartu tabel berada di luar form filter. Pilihan jumlah baris 10/25/50/100.
8. Form tambah/ubah, filter, dan teks judul memakai tipografi global Workspace tanpa aturan lokal yang mengubah font atau jarak huruf seluruh blok; tombol Reset dan Terapkan memakai layout aksi filter global dengan jarak antar tombol dan radius penuh.
9. Form tambah dan ubah wilayah membungkus field menjadi satu atau dua kolom pada layar kecil/menengah dan memakai lima kolom hanya pada layar ekstra lebar; label dan kontrol tidak bertumpuk atau terpotong.
10. Field manual kode pos hanya menerima satu kode pos tepat 5 digit tanpa karakter lain; aturan ini divalidasi di client dan server. Data impor tetap dapat memuat satu kode pos pada setiap baris wilayah.
11. Feedback status sukses pada Master Wilayah hanya dirender sekali oleh layout Workspace.
12. Mode Kartu menampilkan Kode/Nama wilayah, Tingkat/Wilayah induk, dan Status/Jumlah kode pos sebagai pasangan dua kolom dengan separator yang menyatu selebar kartu; layar ponsel beralih ke satu kolom.

## Catatan implementasi

Impor awal berupa perintah Artisan agar file besar (lebih dari 83 ribu baris) tidak diproses di request web. Admin UI tetap menjadi sarana pengelolaan setelah data masuk. Biodata karyawan menyimpan kode referensi, bukan salinan nama wilayah.

## Status implementasi (2026-12-15)

- Rekonsiliasi mencocokkan semua 38 provinsi dan 514 kabupaten/kota dari SQL dengan workbook; rincian padanan dan pengecualian tercatat pada `logs/2026-12-15-hris-region-master-reconciliation.md`.
- SQL digunakan sebagai acuan terbaru untuk tingkat provinsi dan kabupaten/kota. Papua Barat Daya menggunakan kode 96 dari SQL; kode workbook yang konflik dan kode kabupaten/kota lama dicatat sebagai alias.
- Workbook menjadi sumber kecamatan, desa/kelurahan, dan kode pos. Impor lokal berisi 38 provinsi, 514 kabupaten/kota, 7.277 kecamatan, 83.763 desa/kelurahan, serta 83.763 kode pos.
- Halaman Pengaturan HRIS menyediakan pencarian, filter, pagination, penambahan/perubahan nama, arsip/pemulihan, dan pengelolaan kode pos. Biodata mandiri menyediakan kontak darurat dan alamat berjenjang.
- Kode pos dan tingkat bawah bersumber dari workbook 2024; data perlu pemutakhiran sumber berkala.
- Form tambah wilayah hanya menampilkan dan mengirim field kode pos ketika tingkat Desa/Kelurahan dipilih; untuk Provinsi, Kabupaten/Kota, dan Kecamatan field tersebut tersembunyi, dinonaktifkan, dan tidak dapat disimpan.
- Kode wilayah pada form tambah hanya menerima angka dan titik. Kode induk dipilih lewat dropdown hierarkis: Kabupaten/Kota memilih Provinsi; Kecamatan memilih Provinsi lalu Kabupaten/Kota; Desa/Kelurahan memilih Provinsi, Kabupaten/Kota, lalu Kecamatan. Server tetap memverifikasi bahwa kode induk adalah parent langsung dengan tingkat yang sesuai.
- Pada form ubah, segmen kode dapat diedit mengikuti panjang tingkat wilayah yang sama dengan form tambah; prefix parent tetap terkunci. Kode wajib unik secara global, termasuk terhadap wilayah nonaktif, dan perubahan kode ditolak bila wilayah masih memiliki turunan. Referensi alias, kode pos, dan alamat karyawan dipertahankan saat kode leaf berubah.
- Aksi Ubah dari tabel AJAX membuka halaman form penuh tanpa parameter `partial`, sambil mempertahankan filter pencarian/tingkat/status yang sedang dipakai.
- Prefix kode wilayah yang berasal dari kode parent tampil di awal input dan tidak dapat diubah; pengguna hanya dapat mengisi segmen kode turunannya.
- Prefix parent yang terkunci diberi latar berwarna lembut dan keterangan pada field agar berbeda jelas dari bagian kode yang dapat diisi.
- Sebelum tingkat atau parent dipilih, field kode menampilkan kotak petunjuk saja (`Pilih tingkat`/`Pilih parent`) tanpa input segmen disabled; setelah parent tersedia, prefix dan input segmen muncul berdampingan.
- Segmen kode provinsi, kabupaten/kota, dan kecamatan masing-masing tepat 2 angka; segmen desa/kelurahan tepat 4 angka. Input membatasi segmen berdasarkan tingkat, dan validasi server menolak format lain.
- Urutan form tambah menampilkan tingkat dan pilihan parent terlebih dahulu, dengan Kode wilayah dan Nama wilayah sebagai dua field terakhir.
- Pemeriksaan metadata panjang kolom migration harus aman bila driver tidak mengembalikan properti `length`; ekspansi kolom lama tetap ditangani migration incremental berikutnya.
- Migration `000008` menyertakan baseline seed yang versioned dan menambahkan master wilayah ke setiap environment lewat `php artisan migrate --force`; deploy tidak perlu menyalin ulang file SQL/XLSX. Importer Artisan tetap digunakan untuk pembaruan dataset di masa depan.
