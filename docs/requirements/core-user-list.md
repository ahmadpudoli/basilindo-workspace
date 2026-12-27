# Requirement daftar Pengguna Core

## Tujuan

Admin dapat mencari dan mengelola pengguna Workspace melalui daftar yang responsif serta konsisten dengan pola tabel global.

## Acceptance criteria

- Filter pencarian nama/email, role multiselect, status akun (Aktif/Tidak Aktif/Akun sistem), dan jumlah baris divalidasi/diproses server-side.
- Pencarian dikirim saat `Terapkan` atau Enter; Reset, perubahan jumlah baris, sorting, dan pagination memperbarui data melalui AJAX tanpa reload penuh.
- Request `partial=1` mengembalikan JSON `{ "html": "..." }`; GET biasa tetap merender halaman penuh.
- URL query string/history mengikuti state filter, sortir, dan pagination; browser back/forward memulihkan daftar.
- Kartu tabel menampilkan loading selama request dan pesan error bila gagal; request lama dibatalkan saat request baru dijalankan.
- Tabel memakai style global Workspace, ringkasan pagination, indikator arah sorting, serta empty state.
- Mode Tabel membungkus alamat email dan teks perusahaan serta menjaga lebar header/kolom agar tidak saling bertumpuk; layar sempit dapat menggulir tabel secara horizontal.
- Aksi baris menggunakan popup menu global. Edit, Arsipkan, dan Pulihkan mengikuti User policy; Arsipkan memakai soft delete dan tidak menghapus record pengguna. Akun sistem atau akun dengan role terkunci `super_admin` tidak dapat diubah maupun diarsipkan. Role tersebut tidak tersedia untuk assignment, form menjelaskan pembatasan ini, dan server menolak request langsung.
- Aksi Pulihkan tersedia pada menu pengguna arsip untuk role Core `admin` dan `super_admin` melalui permission `restore_user`.
- Mode Tabel/Kartu responsif tersedia, pilihan disimpan per halaman, dan tetap aktif setelah pembaruan AJAX.
- Kartu berlabel menampilkan nama, email, karyawan, role, perusahaan yang dapat diakses, status, dan aksi. Akun non-sistem menunjukkan Aktif atau Tidak Aktif.
- Dalam kartu, field Karyawan dan Status membentang penuh; garis pemisah field tidak terpotong di tengah kartu.
- Tombol tambah berada di kanan blok judul/deskripsi, berlabel “Tambah”, memakai gaya global gradient, dan mempertahankan ikon pengguna-plus.
