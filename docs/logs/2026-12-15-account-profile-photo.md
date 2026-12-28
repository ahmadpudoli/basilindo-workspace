# Foto profil akun Workspace

## Perubahan

- Menambahkan upload, preview, penggantian, dan penghapusan foto profil pada Ringkasan Akun.
- Mendukung JPEG, PNG, dan WebP hingga 2 MB dengan validasi client-side serta Form Request server-side.
- Menyimpan object private pada disk `s3` dengan ULID acak; tabel Workspace menyimpan metadata file saja.
- Menyajikan gambar melalui endpoint authenticated yang memeriksa ID pemilik dan menampilkan foto pada avatar Ringkasan Akun, menu Pengaturan Akun, dan navbar.
- Mencatat event upload/penggantian/penghapusan tanpa menyimpan binary atau object key dalam audit.
- Requirement, checklist, dan kontrol keamanan diperbarui.

## Verifikasi

- `php -l` pada controller, Form Request, route, dan migration berhasil.
- `npm.cmd run build` berhasil; Vite memberi peringatan ukuran chunk PDF yang sudah ada.
- `git diff --check` berhasil dengan peringatan line ending CRLF dari Git.
- Test suite dan verifikasi upload langsung terhadap MinIO belum dijalankan.

## Risiko tersisa

- Migration baru perlu dijalankan pada deployment sebelum route/layout foto profil dipakai.
- Upload MinIO perlu diverifikasi pada environment deployment dengan kredensial dan bucket yang aktif.

## Perbaikan kompresi client-side (2026-12-28)

- Foto yang dipilih kini selalu dikompresi di browser sebelum disubmit; sumber dapat lebih besar dari 2 MiB, tetapi file yang dimasukkan ke upload adalah WebP (JPEG sebagai fallback) maksimal 2 MiB.
- Preview menggambarkan hasil kompresi. Form menampilkan status dan perbandingan ukuran sebelum/sesudah, serta menghalangi submit saat kompresi berlangsung/gagal.
- FormData event menjadi fallback bila browser tidak mengizinkan assignment `input.files`; Form Request Laravel tetap menolak upload di atas 2 MB.
- `node --check resources/js/app.js` lolos. Vite build berhasil diarahkan ke direktori sementara; build langsung ke `public/build` tertahan karena proses tidak dapat menghapus file CSS lama di direktori tersebut.
- Browser verification dan upload MinIO langsung belum dijalankan.
