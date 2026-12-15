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
