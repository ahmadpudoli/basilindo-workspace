# Requirement status akun pengguna Core

## Tujuan

Administrator dapat menandai akun pengguna biasa sebagai Aktif atau Tidak Aktif. Akun tidak aktif tidak dapat login dan sesi aktifnya berakhir pada request berikutnya.

## Acceptance criteria

- Form pengguna menyediakan status Aktif/Tidak Aktif dan memvalidasinya pada client serta server.
- Daftar pengguna menampilkan status dan menyediakan filter status akun.
- Status tidak aktif menolak login dan sesi berjalan diarahkan keluar ketika mengakses request berikutnya.
- Aksi Arsipkan menggunakan soft delete, bukan menghapus record pengguna secara permanen; akun arsip dapat difilter dan dipulihkan oleh pengguna berwenang.
- Role `admin` dan `super_admin` diberi permission granular `restore_user`; daftar arsip menampilkan aksi Pulihkan sesuai policy tersebut.
- Semua akun yang sudah ada tetap Aktif setelah migration incremental.
- Akun sistem ber-role `super_admin` tampil sebagai akun sistem dan tidak dapat diedit, diarsipkan, atau diubah statusnya melalui UI maupun endpoint.
- Perubahan status tercatat pada snapshot audit perubahan pengguna.
