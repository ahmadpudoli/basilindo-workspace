# Field kode pos hanya untuk desa/kelurahan

## Perubahan

- Form tambah Master wilayah menyembunyikan dan menonaktifkan field kode pos untuk tingkat Provinsi, Kabupaten/Kota, dan Kecamatan.
- Field ditampilkan serta diaktifkan ketika tingkat Desa/Kelurahan dipilih; berpindah ke tingkat lain mengosongkan nilainya.
- Validasi server yang sudah ada tetap menolak kode pos pada tingkat selain Desa/Kelurahan.
- Validasi format kode pos diperbarui menjadi tepat 5 digit pada biodata, pengelolaan manual, dan importer.
- Field tambah kode pos manual menerima satu nilai 5 digit saja; penyaring client membuang karakter selain angka, membatasi panjang, dan server menolak input berkoma atau karakter lain.

## Verifikasi

- Meninjau render Blade, pergantian tingkat wilayah di client, dan validasi server `addPostalCodes`.
- Build dan test otomatis tidak dijalankan.
