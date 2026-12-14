# 2026-12-14 — Tipografi seluruh mode kartu

## Perubahan

- Menyamakan ukuran isi, label, teks pendukung, dan badge di seluruh mode kartu daftar HRIS.
- Menambahkan requirement serta checklist terkait tipografi kartu.

## Verifikasi

- Build Vite berhasil; stylesheet baru disalin ke `public/build` dan manifest diperbarui.
- Browser pada daftar Cuti & Sakit mode Kartu mengonfirmasi isi 14,4 px, label 11,84 px, dan badge 12,8 px.
- Pemeriksaan `git diff --check` dilakukan setelah perubahan.

## Risiko tersisa

- Jenis daftar lain memakai aturan CSS bersama yang sama; pemeriksaan visual pada setiap daftar belum dilakukan.
