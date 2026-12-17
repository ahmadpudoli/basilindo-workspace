# Perbaikan ikon pintasan Pengumuman

Tanggal: 2026-12-17

## Perubahan

- Mengganti karakter panah mojibake `â†—` pada pintasan Pengumuman dengan SVG panah diagonal yang inline dan dekoratif.
- Memperbarui requirement dan checklist ikon kartu pintasan.

## Verifikasi

- `git diff --check`: lulus.
- `php artisan view:cache`: lulus.
