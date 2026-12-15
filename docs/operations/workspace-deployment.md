# Deployment Workspace dan sinkronisasi asset

Asset Vite dibuat selama Docker build di tahap Node dan disertakan dalam image
`basilindo-workspace-app:latest`. Server deployment hanya menjalankan Docker
build dan sinkronisasi asset; server tidak menjalankan `npm run build` langsung.

## Build dan rollout

Simpan `APP_BUILD_ID` pada `workspace/.env`. Semua perintah Compose yang
memerlukan interpolasi environment (terutama build) harus menunjuk langsung ke
file tersebut dengan `--env-file workspace/.env`. Compose `env_file` pada
service hanya mengatur environment container dan tidak memasok build arg.
Symlink `.env` di root tidak diperlukan.

Contoh nilai pada `workspace/.env`:

```dotenv
APP_BUILD_ID=20261201-01
```

Nilai yang diteruskan dapat diperiksa dengan:

```bash
docker compose --env-file workspace/.env config --environment | grep '^APP_BUILD_ID='
```

Build dan rollout:

```bash
docker compose --env-file workspace/.env build --no-cache
docker compose -f docker-compose-tools.yml run --rm workspace-assets-sync
docker compose --env-file workspace/.env up -d --force-recreate
docker compose -f infra/docker-compose.yml up -d --force-recreate nginx
```

Perintah sync memakai image `basilindo-workspace-app:latest` yang baru dibangun,
lalu menyalin `public/build` ke direktori host yang di-mount Nginx. Jalankan sync
pada setiap build baru sebelum recreate aplikasi dan Nginx. Tanpa langkah sync,
Nginx tetap menyajikan file release sebelumnya dan URL bundle baru dapat
menghasilkan 404.

Dockerfile menghentikan build bila `APP_BUILD_ID` kosong, bukan membuat asset
menggunakan ID timestamp fallback.

Jika release membawa migration, jalankan setelah container aplikasi baru berjalan:

```bash
docker exec basilindo-workspace-app php artisan migrate --force
```

## Impor master wilayah HRIS

Migration `2026_12_15_000008_seed_core_region_masters` menambahkan baseline wilayah ke database secara otomatis. Seed bundle ikut dalam image pada `workspace/database/region-master-seed.zip.b64`, jadi deployment biasa dan `php artisan migrate --force` juga mengisi production yang sebelumnya hanya memiliki tabel kosong. Prosesnya `insert-or-ignore`: kode wilayah, alias, kode pos, dan perubahan manual yang sudah ada tidak ditimpa. Data seed juga mencatat batch sumber pada `region_import_batches`.

Setelah container baru berjalan, cukup jalankan:

```bash
docker exec basilindo-workspace-app php artisan migrate --force
```

Perintah `hris:import-region-master` tetap tersedia untuk rekonsiliasi/update dataset selanjutnya. Untuk penggunaan itu, salin SQL dan workbook sumber ke container, jalankan `--dry-run`, lalu jalankan kembali tanpa flag tersebut. Verifikasi halaman Pengaturan HRIS menampilkan 38 provinsi, 514 kabupaten/kota, 7.277 kecamatan, dan 83.763 desa/kelurahan/kode pos.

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
