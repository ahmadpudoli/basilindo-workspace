# Requirement foto profil akun Workspace

## Tujuan

Pengguna dapat menambahkan, mengganti, dan menghapus foto profil dari Ringkasan Akun.

## Acceptance criteria

- Halaman Ringkasan Akun menampilkan foto profil atau inisial akun sebagai fallback.
- Navbar dan menu akun menampilkan foto profil akun yang sama, dengan fallback inisial bila foto gagal dimuat.
- Pengguna hanya dapat mengganti atau menghapus foto milik akun yang sedang login.
- Foto yang didukung adalah JPEG, PNG, atau WebP dengan ukuran maksimum 2 MB; validasi dilakukan di browser dan server.
- File disimpan pada disk `s3` private dengan object key acak; binary tidak disimpan di database atau local public disk.
- Metadata file disimpan pada tabel Workspace terpisah dan tidak mengubah model/table identitas Core.
- Foto dibaca melalui endpoint terautentikasi untuk user yang sama, dengan streamed response dan MIME tervalidasi.
- Penggantian foto menyimpan object baru dan metadata sebelum menghapus object lama; kegagalan penyimpanan tidak menghapus foto lama.
- Upload, penggantian, dan penghapusan dicatat pada audit dengan user ID, aktivitas, MIME, dan ukuran file; log/audit tidak menyimpan binary atau object key.
- Form menampilkan preview/pilihan file, validasi terkait field, state gagal, serta konfirmasi/state yang jelas setelah perubahan.
