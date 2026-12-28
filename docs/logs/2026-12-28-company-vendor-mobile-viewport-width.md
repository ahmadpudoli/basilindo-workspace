# Perbaikan lebar viewport daftar Perusahaan dan Vendor

## Perubahan

- Menetapkan wrapper daftar dan kartu tabel Perusahaan/Vendor agar dapat menyusut mengikuti lebar viewport mobile.
- Membatasi scroll horizontal tabel pada area `.table-responsive`, sehingga lebar minimum tabel (1040 px dan 1240 px) tidak memengaruhi lebar halaman.
- Memperbarui acceptance criteria dan checklist untuk perilaku mobile tersebut.

## Analisis

Layout memakai `layouts.app` dan meta viewport yang sama dengan Ringkasan Company. Perbedaannya ada pada tabel daftar yang memiliki lebar minimum besar untuk mempertahankan keterbacaan kolom. Lebar minimum seharusnya hanya berlaku di dalam area scroll tabel; wrapper daftar yang tidak dibatasi bisa ikut melebar dan membuat browser mobile menskalakan seluruh halaman.

## Verifikasi

- Pemeriksaan perubahan dilakukan pada stylesheet global, requirement, checklist, dan log.
- Test aplikasi serta verifikasi langsung di browser/perangkat mobile belum dijalankan.

## Risiko tersisa

- Perilaku akhir perlu dikonfirmasi pada perangkat mobile karena screenshot reproduksi dan browser yang digunakan tidak tersedia sebagai sesi interaktif.
