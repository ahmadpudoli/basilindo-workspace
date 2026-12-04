# 2026-12-04 - Samakan style filter daftar Pengumuman

## Perubahan

- Tombol Kembali dan Buat pengumuman menggunakan ukuran `sm`.
- Form filter memakai `.workspace-list-filter-form` langsung pada elemen form agar padding global diterapkan.
- Tombol Reset dan Terapkan memakai `.workspace-filter-actions`, ukuran `sm`, dan class global `.workspace-filter-apply`; urutannya mengikuti pola Reset lalu Terapkan.
- Requirement dan checklist diperbarui.

## Verifikasi

- `git diff --check` berhasil.
- Kompilasi Blade dan verifikasi browser belum dilakukan karena keterbatasan izin tulis cache pada environment ini.
