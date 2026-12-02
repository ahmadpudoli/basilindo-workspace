# Requirement: Sinkronisasi asset image Workspace ke Nginx

## Tujuan

Asset Vite yang dibuat dalam Docker build harus sama versinya dengan image
Workspace yang sedang dideploy dan tersedia untuk Nginx melalui direktori host.

## Acceptance criteria

- `workspace/Dockerfile` membangun asset pada tahap Node dan menyertakan hasil
  `public/build` dalam image aplikasi; build asset tidak dijalankan langsung
  pada server deployment.
- `APP_BUILD_ID` deployment diteruskan ke Vite dan menjadi bagian terakhir pada
  nama file asset sebelum ekstensi (`app-<hash>-<APP_BUILD_ID>.js` dan
  `app-<hash>-<APP_BUILD_ID>.css`); hash konten tetap menjadi bagian nama file.
- Nilai `APP_BUILD_ID` berasal dari `workspace/.env` dan perintah Docker Compose
  membacanya secara langsung melalui opsi `--env-file workspace/.env`; symlink
  `.env` di root tidak diperlukan. Nilai diteruskan sebagai build arg ke semua
  image Workspace, serta dicatat pada label OCI dan environment image.
- Dockerfile menolak build saat `APP_BUILD_ID` kosong, sehingga build tidak
  diam-diam memakai timestamp fallback dan menghasilkan nama asset yang tidak
  sesuai dengan ID deployment.
- `workspace-assets-sync` mengambil source hanya dari
  `/var/www/workspace-app/public/build` pada image aplikasi yang baru dibangun.
- Asset statis yang dipakai langsung dari `public/vendor` (termasuk Summernote)
  harus masuk ke Git dan Docker build context, lalu ikut tersedia pada document
  root Nginx. Direktori dependency Composer `/vendor` tetap diabaikan.
- Sebelum mengganti output host, sync memvalidasi `manifest.json`, direktori
  `assets`, dan sekurangnya satu file asset di image serta staging copy.
- Hasil sync berada pada `data/workspace-app/public-build`; manifest dan assets
  divalidasi kembali setelah disalin.
- `infra/docker-compose.yml` me-mount `../data/workspace-app/public-build`
  read-only ke `/var/www/workspace-app/public/build`, sesuai document root
  Nginx. File public lain, termasuk `public/vendor`, disalin dari image aplikasi
  melalui `infra/nginx/Dockerfile`.
- Urutan deployment adalah build image baru, sync asset, recreate runtime
  Workspace, lalu recreate Nginx. Nginx tidak perlu dibuild ulang untuk perubahan
  asset setelah bind mount dipasang.
- Bila validasi source atau staging gagal, output host lama tidak dihapus.
- Perubahan asset Vite tidak memerlukan rebuild image Nginx; recreate Nginx
  setelah sinkronisasi agar mount host melayani bundle yang baru.

## Prosedur deployment

Lihat `operations/workspace-deployment.md` untuk perintah build dan rollout. `APP_BUILD_ID`
harus berubah pada setiap deployment agar browser tidak memakai asset dari versi
sebelumnya melalui cache.
