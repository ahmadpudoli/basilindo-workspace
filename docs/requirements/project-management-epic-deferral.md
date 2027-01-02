# Penundaan fitur Epic Project Management

## Tujuan

Epic belum terhubung ke alur Tugas, sehingga seluruh permukaan pengguna untuk mengakses dan mengelola Epic ditutup sampai workflow tersebut siap.

## Requirement

- Hapus Epic dari navigasi Project Management, dashboard, dan ringkasan detail project.
- Nonaktifkan seluruh route CRUD Epic (`index`, `create`, `store`, `edit`, `update`, dan `delete`) termasuk akses langsung melalui URL.
- Hapus Epic dari daftar resource controller agar resource tidak dapat dipanggil melalui route dinamis.
- Pertahankan tabel, record, model, dan relasi Epic yang ada; tidak ada migration penghapusan data Epic.
- Tugas, catatan, komentar, project, dan dokumen tetap berfungsi seperti sebelumnya.

## Acceptance criteria

- Epic tidak terlihat pada menu, ringkasan dashboard, atau detail project.
- Route `/workspace/project-management/epics` dan route create/edit/update/delete Epic mengembalikan 404.
- Data dan struktur database Epic tetap tersedia untuk aktivasi kembali.
