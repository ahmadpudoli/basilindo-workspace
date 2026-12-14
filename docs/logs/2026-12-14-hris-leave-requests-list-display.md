# 2026-12-14 — Pilihan Tampilan Daftar Cuti & Sakit HRIS

## Perubahan

- Menambahkan pilihan Tabel/Kartu untuk daftar pengajuan cuti dan sakit.
- Mode Kartu menampilkan maksimal empat pengajuan per baris pada layar lebar, lalu tiga/dua/satu kolom pada viewport lebih kecil. Field disajikan dengan label dan garis pemisah penuh.
- Menjaga mode tersimpan dan toolbar setelah filter, Reset, sorting, dan pagination AJAX.
- Requirement dan checklist diperbarui.

## Verifikasi

- `php artisan view:cache` berhasil dan `git diff --check` bersih (peringatan yang muncul hanya konversi line ending normal pada dokumentasi).
- Build Vite berhasil; bundle CSS/JavaScript aktif dan manifest `public/build/manifest.json` diperbarui.
- Browser lokal menampilkan toolbar dan empat kartu per baris pada desktop; pada mobile kartu menjadi satu kolom tanpa overflow dari tabel. Pengiriman filter AJAX mempertahankan mode Kartu, toolbar, dan label kolom. Konsol browser tidak melaporkan error.

## Risiko tersisa

- Tidak ada risiko implementasi yang diketahui; suite test proyek tidak dijalankan.
