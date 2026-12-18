# Requirement daftar Karyawan HRIS

## Tujuan

Pengguna HRIS dapat menemukan karyawan dalam scope perusahaannya melalui daftar yang responsif, dengan preferensi tampilan Tabel/Kartu.

## Acceptance criteria

- Filter nama/NIP, perusahaan, status, Reset, sorting, jumlah baris, dan pagination memperbarui daftar lewat AJAX tanpa reload penuh.
- Filter hanya dikirim saat Terapkan atau Enter. Perubahan jumlah baris dan pagination langsung memuat data lewat AJAX.
- Request `partial=1` mengembalikan JSON `{ "html": "..." }`; GET biasa tetap merender halaman penuh.
- Loading tampil pada kartu daftar, error ditampilkan bila request gagal, request lama dibatalkan, dan browser history/query string mempertahankan filter serta sorting.
- Opsi jumlah baris 10/25/50/100 tetap divalidasi di server dengan default 10.
- Sorting server-side memakai whitelist dan indikator arah terlihat.
- Semua aksi baris berada dalam popup menu global dan tunduk pada permission/policy yang sudah berlaku.
- Mode Tabel/Kartu tersimpan per halaman; kartu responsif memberi label pada semua data dan tetap menyertakan status serta aksi.
- Scope `Employee::visibleTo`, otorisasi `viewAny`, dan scope perusahaan pada data/detail karyawan tidak berubah.
- Tombol tambah berada di kanan blok judul/deskripsi, berlabel “Tambah”, dan mempertahankan ikon orang-plus.
