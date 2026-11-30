# Catatan migrasi database saat deployment

- Menambahkan langkah menjalankan `php artisan migrate --force` di container `basilindo-workspace-app` ke `readme-deployment.txt`.
- Menambahkan perintah pemeriksaan `migrate:status`, penjelasan eksekusi production/non-interaktif, dan larangan `migrate:fresh`/reset database production.
- Verifikasi: pemeriksaan diff dan `git diff --check`.
