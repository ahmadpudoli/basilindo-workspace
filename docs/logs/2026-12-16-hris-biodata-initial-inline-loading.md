# Loading inline untuk pemuatan awal wilayah Biodata

## Perubahan

- Pemuatan ulang wilayah tersimpan saat halaman Biodata dibuka tidak lagi menampilkan popup loading global berulang.
- Client mengambil seluruh pilihan pada jalur wilayah tersimpan dengan satu request ke endpoint `selected-path`.
- Dropdown yang sedang mengambil data menampilkan teks status dan spinner inline, lalu kembali menampilkan nilai setelah respons selesai.
- Perubahan wilayah yang dilakukan pengguna tetap menampilkan popup loading global.

## Verifikasi

- Meninjau jalur hidrasi awal serta jalur perubahan pilihan wilayah.
- Build dan test otomatis tidak dijalankan.
