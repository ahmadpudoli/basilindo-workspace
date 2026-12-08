# Pengelolaan sesi akun Workspace

## Tujuan

Pengguna dapat meninjau sesi login aktif milik akunnya dan mencabut akses perangkat yang tidak lagi digunakan dari Pengaturan Akun.

## Acceptance criteria

- Bagian `Sesi Aktif` menjadi item paling bawah di navigasi Pengaturan Akun, tepat setelah `Preferensi Notifikasi`.
- Daftar menampilkan sesi yang masih berada dalam masa berlaku session lifetime, ringkasan browser/platform, alamat IP, waktu aktivitas terakhir, dan penanda perangkat yang sedang digunakan.
- Pengguna hanya dapat melihat dan mencabut sesi yang terikat pada user ID miliknya.
- Pengguna dapat mencabut satu sesi lain atau seluruh sesi lain; sesi saat ini dikecualikan dari kedua aksi.
- Sesi yang dicabut ditolak pada permintaan berikutnya dari perangkat tersebut.
- Pencabutan dicatat dalam audit trail tanpa menaruh session ID ke metadata event; konteks request standar mengikuti AuditLogger.
- Halaman menjelaskan bila pengelolaan tidak tersedia karena session driver bukan `database`.
- Aksi memerlukan autentikasi, CSRF, validasi input, dan pembatasan request.

## Keputusan

- Satu akun boleh memiliki beberapa sesi bersamaan. Pengguna mengelola sesi sendiri; login baru tidak memutus sesi lain.
- Sumber daftar dan pencabutan adalah tabel session Laravel pada koneksi/table dari konfigurasi session aktif.
- Pencabutan sesi lain tidak mengganti session ID sesi saat ini.
