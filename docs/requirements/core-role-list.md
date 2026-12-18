# Requirement daftar Role Core

## Tujuan

Admin dapat menemukan role dengan cepat dan mengelola role melalui daftar tabel yang konsisten dengan pola pagination Workspace.

## Acceptance criteria

- Daftar role memiliki filter nama role, guard, dan jumlah baris per halaman.
- Filter diproses server-side, mempertahankan query string saat berpindah halaman, dan halaman kembali ke halaman pertama saat filter baru diterapkan.
- Pencarian, reset, sorting, pagination, dan perubahan jumlah baris memperbarui tabel melalui AJAX; endpoint mengembalikan `{ "html": "..." }` untuk `partial=1`, sambil mempertahankan state pada query string dan browser history.
- Form filter mengikuti `.workspace-list-filter-form`; kartu tabel menggunakan `.workspace-table-card`, tabel `.workspace-data-table`, footer `.workspace-list-pagination`, dan error/loading state global.
- Header kolom Nama role, Pengguna, dan Guard menyediakan sorting server-side dengan indikator arah yang terlihat.
- Tombol tambah role berlabel “Tambah”, memakai gaya global gradient berikon peran/izin, dan berada di kanan blok judul/deskripsi.
- Tabel menampilkan nama role, jumlah pengguna, guard, dan kolom aksi dalam keadaan responsif.
- Pagination menampilkan ringkasan rentang baris dan total role.
- Tombol Edit membuka form perubahan role/permission.
- Role `super_admin` tidak dapat diedit atau dihapus oleh siapa pun; daftar menampilkan status `Terkunci` tanpa menu aksi.
- Tombol Hapus hanya tersedia untuk role non-sistem dan meminta konfirmasi.
- Menu aksi setiap baris memakai `.workspace-table-action-toggle` dan `.workspace-table-action-menu` global, dengan aksi Edit, Copy, dan Hapus sesuai permission.
- Daftar menyediakan tampilan Tabel/Kartu yang responsif; pilihan tersimpan per halaman dan tetap aktif setelah filter, reset, sortir, serta pagination AJAX.
- Kartu compact menampilkan label nama role, jumlah pengguna, guard, status sistem, dan aksi yang sama dengan tabel.
- Aksi Copy meminta konfirmasi sebelum membuat role baru dengan guard dan permission yang sama, nama unik berakhiran `(Copy)`, tidak menyalin assignment pengguna, dan tidak dapat digunakan untuk `super_admin`.
- Empty state menjelaskan bahwa hasil tidak ditemukan berdasarkan filter aktif.
- Akses halaman dan aksi tetap melewati policy Role yang sudah ada.

## Aturan penggunaan tombol

- `Tambah role`: membuat role baru dan hanya digunakan ketika membutuhkan kelompok akses baru.
- `Edit`: mengubah identitas role dan permission; periksa dampak ke pengguna sebelum menyimpan.
- `Hapus`: hanya untuk role non-sistem yang sudah tidak digunakan; konfirmasi wajib dilakukan.
- `super_admin`: Edit, Hapus, dan Copy tidak ditawarkan; policy dan endpoint menolak perubahan/penghapusan.
- `Copy`: meminta konfirmasi lalu membuat salinan definisi role dan permission untuk disesuaikan; pengguna yang terhubung ke role sumber tidak ikut disalin.
- Permission pada form role dikelompokkan berdasarkan fitur halaman; permission
  CRUD untuk satu resource ditampilkan berurutan dalam satu subkelompok.
- Permission `access_hris` dijelaskan sebagai akses modul utama; permission
  granular HRIS tidak menggantikan permission pembuka modul.
- Form Role dan Edit Pengguna menggunakan grouping fitur/halaman yang sama untuk
  seluruh modul, dengan urutan permission CRUD per resource.
- Subkelompok fitur menggunakan panel expandable yang tertutup secara default,
  menampilkan jumlah permission dan jumlah pilihan secara ringkas.
- Pilih semua pada grup modul dan subgrup fitur menyinkronkan status seluruh checkbox serta jumlah permission terpilih, termasuk status sebagian terpilih.
