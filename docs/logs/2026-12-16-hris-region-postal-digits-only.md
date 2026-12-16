# Validasi angka untuk input kode pos Master wilayah

## Perubahan

- Input kode pos menyaring karakter selain angka dan koma, dengan koma sebagai pemisah beberapa kode.
- Server menolak karakter selain digit/koma dan memvalidasi setiap kode pos berisi 5–6 digit.
- Petunjuk input menyebut format angka dan panjang kode pos.

## Verifikasi

- Meninjau filter input client, validasi form client, dan pemrosesan server untuk penambahan kode pos.
- Build dan test otomatis tidak dijalankan.
