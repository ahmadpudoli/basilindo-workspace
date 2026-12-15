# Rekonsiliasi sumber master wilayah

Tanggal pemeriksaan: 2026-12-15

## Sumber yang dibandingkan

1. `Daftar-Kode-Wilayah-dan-Kode-Pos-Seluruh-Indonesia-2024.xlsx`: Provinsi (38), Kabupaten Kota (514), Kecamatan (7.277), Kelurahan (83.763). Metadata workbook menyebut nomor.net dan Kepmendagri 2022 / Permendagri 2021.
2. `wilayah_penduduk.sql`: skema `wilayah_penduduk(kode, nama, pria, wanita, total)`, satu baris agregat `0 / INDONESIA`, lalu 552 kode provinsi dan kabupaten/kota. Header file menyebut Kepmendagri 300.2.2-2138 Tahun 2025. Data berhenti di kabupaten/kota dan tidak menyediakan kecamatan, desa/kelurahan, maupun kode pos.

File SQL hanya dibaca sebagai teks. Pernyataan `DROP TABLE` dan `CREATE TABLE` di dalamnya tidak dijalankan.

## Hasil rekonsiliasi provinsi dan kabupaten/kota

Pencocokan satu-ke-satu menggunakan tingkat wilayah, kode, dan nama yang dinormalisasi. Prefix `Kabupaten`/`Kab.`, singkatan dalam tanda kurung, spasi, titik, serta typo yang jelas `Oaya` → `Daya` dinormalisasi. Kode sama menjadi prioritas; jika kode berbeda, nama dinormalisasi dipakai untuk mendeteksi wilayah yang berganti kode.

| Hasil | Jumlah |
|---|---:|
| Kode dan nama cocok setelah normalisasi | 535 |
| Nama sama, kode berubah (termasuk Papua Barat Daya) | 7 |
| Kode sama, nama berbeda/alias | 10 |
| Data tanpa pasangan | 0 |

Seluruh 38 provinsi dan 514 kabupaten/kota di kedua sumber memiliki satu pasangan. Jadi entitas yang sama digabung menjadi satu; perbedaan kode dicatat sebagai alias lama.

### Nama sama, kode berubah

| Nama kanonis | Kode 2025 (SQL) | Kode workbook 2024 | Tindakan |
|---|---|---|---|
| Papua Barat Daya | 96 | 92 | Pakai kode 96; kode 92 dari workbook menjadi alias historis, karena 92 juga dipakai Papua Barat |
| Kabupaten Sorong | 96.01 | 92.01 | Satu wilayah; pakai kode 96.01 |
| Kabupaten Sorong Selatan | 96.02 | 92.04 | Satu wilayah; pakai kode 96.02 |
| Kabupaten Raja Ampat | 96.03 | 92.05 | Satu wilayah; pakai kode 96.03 |
| Kabupaten Tambrauw | 96.04 | 92.09 | Satu wilayah; pakai kode 96.04 |
| Kabupaten Maybrat | 96.05 | 92.10 | Satu wilayah; pakai kode 96.05 |
| Kota Sorong | 96.71 | 92.71 | Satu wilayah; pakai kode 96.71 |

Nama provinsi pada SQL tertulis `Papua Barat Oaya`; tabel di atas memakai `Papua Barat Daya` yang tercantum di workbook dan cocok dengan kode 96 pada daftar wilayah Kemendagri. Jadi ini koreksi typo sumber SQL, bukan wilayah tambahan.

### Kode sama, nama berbeda/alias

Untuk semua baris berikut, kedua sumber menunjuk satu entitas karena kodenya sama. Gunakan nama SQL 2025 sebagai nama kanonis; simpan label workbook sebagai alias pencarian.

| Kode | Nama SQL 2025 | Nama workbook 2024 |
|---|---|---|
| 31 | Daerah Khusus Ibukota Jakarta | DKI Jakarta |
| 31.01 | Kabupaten Administrasi Kepulauan Seribu | Kab. Kepulauan Seribu |
| 31.71 | Kota Administrasi Jakarta Pusat | Kota Jakarta Pusat |
| 31.72 | Kota Administrasi Jakarta Utara | Kota Jakarta Utara |
| 31.73 | Kota Administrasi Jakarta Barat | Kota Jakarta Barat |
| 31.74 | Kota Administrasi Jakarta Selatan | Kota Jakarta Selatan |
| 31.75 | Kota Administrasi Jakarta Timur | Kota Jakarta Timur |
| 34 | Daerah Istimewa Yogyakarta | DI Yogyakarta |
| 73.10 | Kabupaten Pangkajene dan Kepulauan | Kab. Pangkajene Kepulauan |
| 75.04 | Kabupaten Pohuwato | Kab. Pahuwato |

Variasi format lain yang berhasil dinormalisasi (mis. `Kabupaten`/`Kab.`, NTB/NTT dalam kurung, singkatan `Kep.`) termasuk pada 535 pasangan kode dan nama yang cocok; variasi tersebut tidak menghasilkan entitas baru.

- Kolom pria/wanita/total merupakan statistik penduduk, bukan atribut master alamat HRIS.
- Kode pos hanya ditemukan pada workbook; simpan terpisah dengan metadata sumber, dan validasi tersendiri.

## Rekonsiliasi yang disarankan

1. Untuk 552 provinsi dan kabupaten/kota, gunakan kode/nama SQL 2025 sebagai kanonis, dengan koreksi nama provinsi 96 ke `Papua Barat Daya`.
2. Simpan label workbook yang berbeda sebagai alias nama; kode 2024 untuk PBD dan enam kabupaten/kota Papua Barat Daya menjadi alias kode historis.
3. Jangan mengubah massal data karyawan lama tanpa aturan migrasi; resolusi alias harus mempertahankan pembacaan referensi lama.
4. Untuk kecamatan, desa/kelurahan, dan kode pos, gunakan workbook 2024 sebagai kandidat lalu validasi semua parent code terhadap hirarki 2025 sebelum impor.
5. Catat sumber, versi, tanggal efektif, status validasi, dan batch impor.

## Batas verifikasi

Tingkat provinsi dan kabupaten/kota telah dipasangkan seluruhnya berdasarkan isi kedua file. Ini belum memvalidasi 83 ribu kode desa/kelurahan atau kode pos terhadap lampiran resmi. Belum ada data yang diimpor ke database.

## Referensi aturan

- [Kepmendagri 300.2.2-2138 Tahun 2025 — JDIH BPK](https://peraturan.bpk.go.id/Details/322942/keputusan-mendagri-no-nomor-30022-2138-tahun)
- [Kepmendagri 300.2.2-2430 Tahun 2025 — perubahan — JDIH BPK](https://peraturan.bpk.go.id/Details/322912/keputusan-mendagri-no-30022-2430-tahun-2025)
- [Daftar kode provinsi Kemendagri yang menampilkan Papua Barat Daya berkode 96](https://bpsdm.kemendagri.go.id/getdownloadlaporan/297)
