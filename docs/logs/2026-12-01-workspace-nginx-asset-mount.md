# 2026-12-01 — Mount asset Workspace pada Nginx

## Perubahan

- Nginx pada `infra/docker-compose.yml` me-mount
  `../data/workspace-app/public-build` read-only ke
  `/var/www/workspace-app/public/build`.
- Asset Vite yang sudah disinkronkan dari image Workspace sekarang dilayani
  Nginx lewat volume host yang sama dengan service tools.
- Build ID tetap menjadi bagian nama asset agar browser meminta URL baru saat
  deployment menggunakan ID baru.
- Pesan validasi Dockerfile menjelaskan symlink root `.env` yang menunjuk ke
  `workspace/.env`, sumber tunggal `APP_BUILD_ID`.

## Verifikasi

- Review mount host/container terhadap document root pada konfigurasi Nginx.
- `git diff --check` berhasil.
- Belum menjalankan build Docker atau smoke test runtime pada VM.

## Risiko tersisa

- Pastikan symlink `.env` sudah dibuat di root deployment dan jalankan asset
  sync sebelum recreate Nginx.
- Perubahan file di luar `public/build` seperti `public/vendor` tetap masuk ke
  image Nginx melalui Dockerfile; perubahan tersebut memerlukan rebuild image
  Nginx. Perubahan bundle Vite hanya memerlukan sync dan recreate Nginx.
