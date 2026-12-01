# Requirement: Sinkronisasi asset image Workspace ke Nginx

## Tujuan

Asset Vite yang dibuat dalam Docker build harus sama versinya dengan image
Workspace yang sedang dideploy dan tersedia untuk Nginx melalui direktori host.

## Acceptance criteria

- `workspace/Dockerfile` membangun asset pada tahap Node dan menyertakan hasil
  `public/build` dalam image aplikasi; build asset tidak dijalankan langsung
  pada server deployment.
- `APP_BUILD_ID` deployment diteruskan ke Vite dan muncul pada nama output asset;
  hash konten tetap menjadi bagian dari nama file.
- Nilai `APP_BUILD_ID` berasal dari `workspace/.env`, diteruskan sebagai build
  arg ke semua image Workspace menggunakan `docker compose --env-file
  workspace/.env`, dan dicatat pada label OCI serta environment image agar versi
  aktif dapat diperiksa.
- `workspace-assets-sync` mengambil source hanya dari
  `/var/www/workspace-app/public/build` pada image aplikasi yang baru dibangun.
- Sebelum mengganti output host, sync memvalidasi `manifest.json`, direktori
  `assets`, dan sekurangnya satu file asset di image serta staging copy.
- Hasil sync berada pada `data/workspace-app/public-build`; manifest dan assets
  divalidasi kembali setelah disalin.
- Nginx me-mount direktori host itu read-only pada lokasi `public/build` di
  document root. Konfigurasi Nginx berada pada Compose infra di luar repository
  Workspace dan harus menunjuk ke host path yang sama.
- Urutan deployment adalah build image baru, sync asset, recreate runtime
  Workspace, lalu recreate Nginx. Nginx tidak perlu dibuild ulang untuk perubahan
  asset setelah bind mount dipasang.
- Bila validasi source atau staging gagal, output host lama tidak dihapus.

## Prosedur deployment

Lihat `operations/workspace-deployment.md` untuk perintah build dan rollout. `APP_BUILD_ID`
harus berubah pada setiap deployment agar browser tidak memakai asset dari versi
sebelumnya melalui cache.
