# 2026-12-02 - Sumber APP_BUILD_ID langsung dari workspace/.env

## Perubahan

- Runbook deployment memakai `docker compose --env-file workspace/.env` untuk build dan menjalankan service; symlink `.env` di root tidak lagi diperlukan.
- Requirement dan checklist asset sync diperbarui untuk menjelaskan sumber build ID langsung dan keharusan sinkronisasi folder asset host sebelum Nginx di-recreate.
- Alasan teknis pemilihan `--env-file` didokumentasikan pada requirement asset sync.

## Verifikasi

- Review statis urutan build -> asset sync -> recreate runtime Workspace -> recreate Nginx.
- Perintah runtime Docker tidak dijalankan pada host deployment ini.

## Risiko tersisa

- Hasil deploy harus tetap menjalankan service `workspace-assets-sync` setelah build image baru. Jika langkah itu dilewati, mount Nginx masih berisi asset release sebelumnya.
