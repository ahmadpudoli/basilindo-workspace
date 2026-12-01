# Deployment Workspace dan sinkronisasi asset

Asset Vite dibuat selama Docker build di tahap Node dan disertakan dalam image
`basilindo-workspace-app:latest`. Server deployment hanya menjalankan Docker
build dan sinkronisasi asset; server tidak menjalankan `npm run build` langsung.

## Build dan rollout

Simpan `APP_BUILD_ID` pada `workspace/.env`. Supaya perintah Compose standar
membaca file yang sama tanpa opsi tambahan dan tanpa menduplikasi ID, buat
symlink `.env` di root project satu kali pada host Linux:

```bash
ln -s workspace/.env .env
```

Jika root `.env` sudah ada, pertahankan isinya dan gunakan
`docker compose --env-file workspace/.env ...` sebagai alternatif.

Contoh nilai pada `workspace/.env`:

```dotenv
APP_BUILD_ID=20261201-01
```

Nilai yang diteruskan dapat diperiksa dengan `docker compose config --environment`
dan filter `APP_BUILD_ID`.

Build dan rollout:

```bash
docker compose build --no-cache
docker compose -f docker-compose-tools.yml run --rm workspace-assets-sync
docker compose up -d --force-recreate
docker compose -f infra/docker-compose.yml up -d --force-recreate nginx
```

Dockerfile menghentikan build bila `APP_BUILD_ID` kosong, bukan membuat asset
menggunakan ID timestamp fallback.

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

Service Nginx pada `infra/docker-compose.yml` bind mount host
`../data/workspace-app/public-build` read-only ke
`/var/www/workspace-app/public/build`, sesuai document root di konfigurasi
Nginx. Folder `public` lain, termasuk `public/vendor`, disalin dari image
aplikasi oleh `infra/nginx/Dockerfile`. Setelah sync, recreate Nginx agar mount
memakai asset release yang baru. Nginx tidak perlu dibuild ulang untuk perubahan
asset Vite karena konten `public/build` datang dari bind mount.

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
