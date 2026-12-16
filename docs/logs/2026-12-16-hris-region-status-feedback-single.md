# Feedback status Master Wilayah tunggal

## Perubahan

- Menghapus render flash `status` lokal di halaman Master Wilayah karena layout Workspace sudah menampilkan pesan tersebut.
- Pesan sukses kini hanya dirender oleh layout global.

## Verifikasi

- Meninjau render feedback pada layout global dan halaman Master Wilayah.
- `git diff --check` dijalankan; build/test otomatis tidak dijalankan.
