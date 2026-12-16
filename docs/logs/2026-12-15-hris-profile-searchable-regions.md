# Pencarian dan loading dropdown wilayah Biodata

## Perubahan

- Dropdown provinsi, kabupaten/kota, kecamatan, desa/kelurahan, dan kode pos pada form Biodata ditingkatkan dengan kolom pencarian; nilai tetap disinkronkan ke select native agar request form kompatibel.
- Pemuatan daftar wilayah turunan dan kode pos menampilkan popup loading Workspace dan menutupnya setelah request selesai.
- Tombol dropdown mengikuti status aktif/nonaktif dari select wilayah terkait.
- Overflow panel form dibuka agar menu pencarian dapat tampil penuh melewati batas kartu.
- Hirarki pemuatan dipastikan berurutan. Tingkat turunan dan kode pos tetap nonaktif selama menunggu pilihan induk atau respons endpoint; pemuatan awal nilai tersimpan dimulai setelah listener popup loading tersedia.
- Opsi hasil fetch memakai tombol pilihan dan event delegation, sehingga pilihan dinamis selalu memperbarui select dan memicu pemuatan tingkat berikutnya.
- Select native pendukung disembunyikan langsung oleh enhancement agar tidak muncul sebagai kontrol kedua di samping tombol searchable.

## Verifikasi

- Meninjau implementasi alur dropdown dan pemanggilan endpoint wilayah bertingkat.
- Build dan test otomatis tidak dijalankan.
