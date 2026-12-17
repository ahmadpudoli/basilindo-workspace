# Tata letak kartu Master Wilayah

## Perubahan

- Kartu Master Wilayah menampilkan Kode/Nama wilayah, Tingkat/Wilayah induk, dan Status/Jumlah kode pos dalam dua kolom.
- Layar ponsel menggunakan satu kolom; aksi tetap memenuhi lebar kartu.
- Koreksi setelah review visual: Wilayah induk disusun sejajar dengan Tingkat, sehingga kedua garis bawah field bertemu dan membentang selebar kartu.
- Requirement dan checklist Master Wilayah diperbarui.

## Verifikasi

- Browser mengonfirmasi layout satu kolom pada viewport 390 px dan dua kolom pada viewport 900 px.
- Setelah review gambar, browser mengonfirmasi Tingkat dan Wilayah induk berada pada baris grid yang sama dengan lebar sel seimbang, sehingga separator membentuk garis penuh.
- `git diff --check` berhasil.
- Test aplikasi tidak dijalankan.
