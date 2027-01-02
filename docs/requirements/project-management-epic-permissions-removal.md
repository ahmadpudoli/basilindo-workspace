# Penghapusan permission Epic yang ditunda

## Tujuan

Epic belum menjadi bagian dari alur kerja aktif Project Management. Permission Epic karena itu tidak ditawarkan atau dipertahankan pada role dan permission tambahan pengguna sampai fitur Epic siap dipakai.

## Requirement

- Hapus `view_epic`, `view_any_epic`, `create_epic`, `update_epic`, dan `delete_epic` dari form assignment permission role dan pengguna.
- Hapus grant kelima permission tersebut dari seluruh role dan pengguna yang memilikinya.
- Hapus kelima entri dari katalog permission aplikasi agar seeder dan form administrasi tidak mengaktifkannya lagi.
- Pertahankan data dan struktur domain Epic; perubahan ini hanya menghapus permission/grant Epic.
- Tidak mengubah permission untuk Project, Tugas, Catatan, Komentar, atau modul lain.

## Acceptance criteria

- Form role dan pengguna tidak menampilkan permission Epic.
- Database tidak lagi memiliki lima permission Epic atau assignment role/pengguna terkait.
- Permission lain tetap ada dan assignment-nya tidak berubah.
- Seeder Workspace tidak membuat ulang permission Epic.
- Migration aman dijalankan lebih dari sekali dan tidak mengubah tabel/domain Epic.
