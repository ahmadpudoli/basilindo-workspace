# Pilihan tampilan Ringkasan Cuti HRIS — 2026-12-11

## Perubahan

- Menambahkan pilihan Tabel/Kartu pada daftar Ringkasan Cuti.
- Default Tabel; preferensi Kartu tersimpan di browser dan bertahan saat tabel diperbarui melalui AJAX.
- Kartu menata informasi dalam grid ringkas responsif dengan label kolom.
- Kolom Jenis membentang penuh pada kartu agar garis pemisahnya utuh.
- Ikon untuk pratinjau dokumen menggunakan simbol berkas, bukan printer.

## Verifikasi

- `npm.cmd --cache "$env:TEMP\basilindo-npm-cache" run build`, `node --check resources/js/app.js`, dan `git diff --check` berhasil.
- Test aplikasi tidak dijalankan.
