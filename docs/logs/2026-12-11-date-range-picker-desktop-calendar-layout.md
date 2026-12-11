# Layout kalender ganda date range picker desktop — 2026-12-11

## Perubahan

- Memberi lebar minimum efektif pada popover date range picker di desktop agar preset dan dua kalender dapat tampil berdampingan.
- Mempertahankan aturan satu kalender dan lebar popover responsif pada mobile.

## Verifikasi

- `npm.cmd --cache "$env:TEMP\basilindo-npm-cache" run build` dan `git diff --check` berhasil.
- Test aplikasi tidak dijalankan.
