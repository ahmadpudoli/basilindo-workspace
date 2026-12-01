# Release checklist dan rollback

## Sebelum release

- [ ] Review migration dan rollback path.
- [ ] Jalankan `php artisan test` dan `npm.cmd run build`.
- [ ] Jalankan `php artisan migrate --pretend` pada seluruh migration baru.
- [ ] Verifikasi secret manager, konfigurasi login lokal, MinIO private bucket,
  queue worker, dan scheduler. Jika OIDC diaktifkan, verifikasi redirect URI dan credential.
- [ ] Ambil backup PostgreSQL dan catat backup object storage terbaru.
- [ ] Verifikasi health endpoint, authorization scope, dan smoke test login.

## Rollout

1. Tetapkan `APP_BUILD_ID` baru dan build image aplikasi, seluruh worker, serta
   scheduler.
2. Jalankan `docker compose -f docker-compose-tools.yml run --rm workspace-assets-sync`;
   pastikan manifest dan direktori `assets` tersedia pada host.
3. Recreate `workspace-app`, lalu jalankan migration yang kompatibel secara
   backward di container baru.
4. Recreate worker/scheduler setelah migration selesai; recreate Nginx agar
   membaca asset hasil sync. Nginx harus bind mount direktori host secara
   read-only.
5. Smoke test `/up`, asset CSS/JS, login, daftar user, CRM, project, upload, dan
   download.

## Rollback

- Hentikan rollout dan pertahankan worker pada versi yang kompatibel.
- Kembalikan image/code ke release sebelumnya.
- Jangan menjalankan `migrate:rollback` otomatis pada production; evaluasi migration
  dan gunakan forward-fix atau restore snapshot yang telah disetujui.
- Revoke/rotate credential yang terindikasi bocor.
- Catat incident, waktu, actor, backup point, dan hasil validasi.
