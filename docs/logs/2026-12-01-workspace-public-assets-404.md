# 2026-12-01 — Diagnosis 404 asset publik Workspace

## Temuan dan perubahan

- Screenshot menunjukkan request CSS/JS Vite dan Summernote mendapat 404 dari
  host Nginx.
- File Summernote ada di checkout lokal, tetapi `**/vendor/` pada `.gitignore`
  mengabaikannya sehingga tidak ikut source deployment.
- Mengizinkan `workspace/public/vendor/**` pada Git dan Docker build context.
- Dokumentasi menjelaskan bahwa sync `public/build` hanya menyalin bundle Vite;
  file lain dalam `public` tetap harus tersedia pada Nginx document root.

## Verifikasi

- Memastikan path asset Summernote ada di checkout dan sebelumnya terabaikan Git.
- Belum menjalankan Docker build atau verifikasi Nginx pada VM.

## Risiko tersisa

- Compose/Dockerfile Nginx berada di luar repository ini. Lokasi `root` dan
  keberadaan file Vite pada Nginx perlu diperiksa di host untuk menuntaskan 404
  bundle CSS/JS.
