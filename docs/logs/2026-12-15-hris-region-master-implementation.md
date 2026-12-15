# Log implementasi master wilayah HRIS — 2026-12-15

## Hasil

- Rekonsiliasi 38 provinsi dan 514 kabupaten/kota dari SQL terbaru terhadap workbook selesai; semua baris mendapat pasangan. Rincian perubahan kode/nama dan alias ada di `2026-12-15-hris-region-master-reconciliation.md`.
- Migration incremental menambahkan master wilayah, alias, kode pos, batch impor, field alamat/kontak darurat karyawan, dan permission granular.
- Import dry-run dan impor aktual workbook berhasil. Batch: `01M9WA6W8KR2D5Q2DYW6DBCTMG`.
- Data aktif terverifikasi: 38 provinsi, 514 kabupaten/kota, 7.277 kecamatan, 83.763 desa/kelurahan, 83.763 kode pos, serta 1.581 alias.
- UI Pengaturan HRIS mendukung pencarian, filter, tambah/ubah nama, arsip/pemulihan wilayah dan kode pos. Biodata mandiri mendukung kontak darurat dan alamat berjenjang dengan validasi server-side.
- Importer membaca SQL sebagai teks, tidak mengeksekusinya, mendukung dry-run dan pembacaan workbook per sheet.

## Verifikasi

- `php -l` untuk controller, importer, command, bootstrap, routes, dan seeder: lulus.
- `php artisan route:list --path=workspace/settings/hris/regions`: lima route pengelolaan terdaftar.
- Migration individual berhasil diterapkan dan query agregat database mengonfirmasi jumlah di atas.
- Test suite tidak dijalankan.

## Batasan

Kode pos dan tingkat kecamatan/desa/kelurahan bersumber dari workbook 2024. Data perlu diperbarui dari sumber yang lebih baru bila tersedia. Direktori `workspace/storage/logs` tidak dapat ditulis pada environment ini; route-list dijalankan dengan logging stderr.

## Perbaikan deployment

Migration `000006` kini membaca `source_version.length` secara null-safe. Jika metadata driver tidak menyediakan panjang kolom, migration tidak mencoba perubahan yang redundan pada skema baru; migration `000007` tetap menangani pelebaran skema lama.

Migration `000008` menambahkan baseline dataset ke database setiap environment; runbook deployment kini memakai `php artisan migrate --force` sebagai langkah deploy.

## Data migration seed

- Menambahkan `2026_12_15_000008_seed_core_region_masters` dengan bundle baseline terkompresi di dalam file migration agar tidak ada file release terpisah yang tertinggal. Migration mengimpor per batch ke koneksi `core` dengan `insertOrIgnore`, urutan parent-first, verifikasi checksum, dan catatan batch sumber.
- Seed berisi 91.592 wilayah, 1.581 alias, dan 83.763 kode pos; deployment tidak lagi perlu memindahkan file SQL/XLSX untuk instalasi pertama.
- Migration seed diterapkan lokal dan selesai. Karena lokal sudah berisi baseline, `insertOrIgnore` mempertahankan data tersebut.
