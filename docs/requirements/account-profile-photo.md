# Requirement foto profil akun Workspace

## Tujuan

Pengguna dapat menambahkan, mengganti, dan menghapus foto profil dari Ringkasan Akun.

## Acceptance criteria

- Halaman Ringkasan Akun menampilkan foto profil atau inisial akun sebagai fallback.
- Navbar dan menu akun menampilkan foto profil akun yang sama, dengan fallback inisial bila foto gagal dimuat.
- Pengguna hanya dapat mengganti atau menghapus foto milik akun yang sedang login.
- Foto sumber yang dipilih dapat berupa JPEG, PNG, atau WebP. Browser mengompresi setiap foto di sisi client sebelum submit, termasuk foto sumber yang sudah di bawah batas, lalu mengganti file input/FormData dengan hasil kompresi.
- Hanya file hasil kompresi berukuran maksimum 2 MiB (2.097.152 byte) yang boleh dikirim. Client menahan submit bila kompresi gagal atau hasilnya masih lebih besar; Form Request Laravel tetap memvalidasi format gambar dan batas 2 MB sebagai pertahanan server-side.
- UI menampilkan status kompresi dan ukuran sumber dibanding hasil kompresi. Preview menggunakan file hasil kompresi yang sama dengan file yang akan diunggah.
- File disimpan pada disk `s3` private dengan object key acak; binary tidak disimpan di database atau local public disk.
- Metadata file disimpan pada tabel Workspace terpisah dan tidak mengubah model/table identitas Core.
- Foto dibaca melalui endpoint terautentikasi untuk user yang sama, dengan streamed response dan MIME tervalidasi.
- Penggantian foto menyimpan object baru dan metadata sebelum menghapus object lama; kegagalan penyimpanan tidak menghapus foto lama.
- Upload, penggantian, dan penghapusan dicatat pada audit dengan user ID, aktivitas, MIME, dan ukuran file; log/audit tidak menyimpan binary atau object key.
- Form menampilkan preview/pilihan file, validasi terkait field, state gagal, serta konfirmasi/state yang jelas setelah perubahan.
