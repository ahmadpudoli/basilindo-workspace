# Penanda field wajib pada Biodata

## Perubahan

- Menambahkan tanda bintang merah kondisional pada field kontak darurat ketika salah satu field diisi.
- Menambahkan tanda pada alamat lengkap dan provinsi, kabupaten/kota, kecamatan, serta desa/kelurahan ketika alamat atau salah satu wilayah diisi.
- Nomor HP pribadi dan kode pos tidak ditandai wajib karena validasi server mengizinkan keduanya kosong.

## Verifikasi

- Menyesuaikan kondisi penanda dengan aturan validasi server dan validasi client Biodata.
- Build dan test otomatis tidak dijalankan.
