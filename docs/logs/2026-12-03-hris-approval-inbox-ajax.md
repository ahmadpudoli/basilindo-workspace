# 2026-12-03 - AJAX inbox Persetujuan HRIS

## Perubahan

- Inbox Persetujuan HRIS memakai handler tabel bersama untuk pencarian saat
  Terapkan/Enter, filter jenis/tahap, Reset, sorting, jumlah baris, dan pagination.
- Request `partial=1` mengembalikan isi kartu tabel saja, dengan scope inbox dan
  permission `view_hris_approvals` yang sama; GET biasa tetap merender halaman penuh.
- Loading dan error tampil di area tabel/form, query string/history mengikuti state
  aktif, dan request sebelumnya dibatalkan saat request baru dimulai.
- Kata kunci divalidasi server dengan batas 120 karakter; limit tetap di-whitelist
  ke 10/25/50/100.
- Tabel approval menerima class/modifier global dari Blade pada render awal, dengan
  alokasi lebar kolom eksplisit dan ruang lebih untuk tombol aksi.

## Verifikasi

- PHP lint dan kompilasi Blade berhasil.
- Build Vite berhasil.
- Browser memuat inbox dengan sesi terotorisasi; request pencarian `partial=1`
  mengembalikan fragmen tabel saja, dan loading berakhir setelah respons sukses.
- Tidak ada error JavaScript pada console.
