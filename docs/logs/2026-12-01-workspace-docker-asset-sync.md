# 2026-12-01 — Sinkronisasi asset Docker Workspace

## Perubahan

- Mengganti service contoh emeterai di `docker-compose-tools.yml` dengan
  `workspace-assets-sync` yang menyalin asset dari image Workspace.
- Sync memvalidasi manifest dan asset pada image, membuat staging copy, lalu
  memverifikasi hasil pada direktori host.
- Nama bundle Vite menyertakan `APP_BUILD_ID` dan hash konten.
- `APP_BUILD_ID` diambil dari `workspace/.env` melalui opsi `--env-file` dan diteruskan ke semua image;
  Docker image menyimpan label OCI dan environment build ID.
- Runbook deployment, requirement Nginx, checklist, dan peta dokumentasi
  diperbarui dengan urutan build, sync, dan recreate runtime.

## Verifikasi

- Review statis Dockerfile, konfigurasi Vite, Compose tools, dan instruksi rollout.
- Validasi Docker Compose/build dan smoke test Nginx belum dijalankan.

## Risiko tersisa

- Compose Nginx berada di `infra/docker-compose.yml` di luar repository ini;
  bind mount `data/workspace-app/public-build` perlu diterapkan dan diverifikasi
  pada repository/host infra.
