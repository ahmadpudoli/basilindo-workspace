# Format nomor HP Indonesia pada Biodata

## Perubahan

- Field nomor HP pribadi dan kontak darurat menyaring input agar hanya menyimpan digit, memakai keypad numerik, dan memberi petunjuk format `08…`.
- Validasi client dan Laravel mensyaratkan awalan `08` dan panjang 10–14 digit.
- Batas 14 digit adalah inferensi dari maksimum 15 digit nomor internasional, dikurangi kode negara Indonesia `62`, lalu ditambah prefiks nasional `0` yang ditulis pada format input domestik.

## Verifikasi

- Meninjau markup field, penyaringan input, validasi client, dan rule Laravel.
- Build dan test otomatis tidak dijalankan.

## Referensi

- Rencana Dasar Teknis Nasional Penomoran Telekomunikasi, Peraturan Menteri Komunikasi dan Informatika Nomor 14 Tahun 2018, JDIH BPK.
