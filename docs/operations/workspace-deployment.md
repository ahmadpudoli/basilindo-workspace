# Deployment Workspace dan sinkronisasi asset

Asset Vite dibuat selama Docker build di tahap Node dan disertakan dalam image
`basilindo-workspace-app:latest`. Server deployment hanya menjalankan Docker
build dan sinkronisasi asset; server tidak menjalankan `npm run build` langsung.

## Build dan rollout

Simpan `APP_BUILD_ID` pada `workspace/.env`. Compose service sudah memakai file
tersebut saat runtime. Karena Compose tidak memakai `env_file` untuk interpolasi
build arg, sertakan `--env-file workspace/.env` pada perintah build.

Contoh nilai pada `workspace/.env`:

```dotenv
APP_BUILD_ID=20261201-01
```

Build dan rollout:

```bash
docker compose --env-file workspace/.env build --no-cache
docker compose -f docker-compose-tools.yml run --rm workspace-assets-sync
docker compose --env-file workspace/.env up -d --force-recreate
docker compose -f infra/docker-compose.yml up -d --force-recreate nginx
```

Opsi `--env-file workspace/.env` wajib saat build. Jika terlewat, Dockerfile
akan menghentikan build dengan pesan error, bukan membuat asset menggunakan ID
timestamp fallback.

Jika release membawa migration, jalankan setelah container aplikasi baru berjalan:

```bash
docker exec basilindo-workspace-app php artisan migrate --force
```

Tidak perlu menjalankan `optimize:clear` terpisah; entrypoint image sudah
membersihkan dan membangun ulang cache Laravel saat container start.

Jangan jalankan recreate aplikasi/Nginx bila build atau asset sync gagal. Sync
memeriksa `manifest.json`, direktori `assets`, dan file hasil build sebelum
menghapus output lama. Hasil host berada di `data/workspace-app/public-build`.

## Mount Nginx

Service Nginx pada Compose infra harus bind mount host
`data/workspace-app/public-build` read-only ke subdirektori `build` pada document
root Workspace, sehingga URL `/build/...` dilayani dari hasil sync. Jika Compose
infra berada di direktori `infra/`, host path relatifnya biasanya
`../data/workspace-app/public-build`. Target container harus disesuaikan dengan
document root di konfigurasi Nginx. Recreate Nginx setelah sync supaya mount
mengarah ke direktori hasil build yang baru.

Compose infra tidak berada di repository Workspace ini; pastikan mount tersebut
diterapkan di konfigurasi deployment Nginx.

Asset langsung seperti `/vendor/summernote/...` juga harus ada di Nginx document
root. Sync `public/build` hanya menyalin bundle Vite; file lain di `public` perlu
ikut disalin dari image Workspace atau dipasang melalui mount public tersendiri.

## Cache asset

Docker build meneruskan `APP_BUILD_ID` ke Vite. Nama entry, chunk, dan asset
berakhir dengan ID tersebut tepat sebelum ekstensi, dengan hash konten tetap
disertakan (contoh: `app-a1b2c3-20261201-01.js`). Gunakan ID unik setiap rollout
agar browser meminta URL asset baru dan tidak memakai bundle versi sebelumnya
dari cache.

Dockerfile juga menyimpan ID pada label `org.opencontainers.image.version` dan
environment image. Lihat ID image dan container aktif dengan:

```bash
docker image inspect basilindo-workspace-app:latest --format '{{ index .Config.Labels "org.opencontainers.image.version" }}'
docker exec basilindo-workspace-app printenv APP_BUILD_ID
```
