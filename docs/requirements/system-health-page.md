# Requirement: Halaman Kesehatan Sistem Core

## Tujuan

Administrator dapat memastikan dependency utama dan proses latar belakang Workspace aktif dari halaman Pengaturan.

## Acceptance criteria

- Halaman berada di Core → Pengaturan dan hanya dapat dibaca dengan `view_system_health` atau role `super_admin`.
- Menjalankan diagnostik memerlukan `view_system_health` dan `test_system_connections`, atau role `super_admin`; POST dibatasi rate limit.
- Operator berwenang dapat mengirim notifikasi Web Push uji secara eksplisit ke semua perangkat aktif milik `admin@basilindo.co.id`; judul tes adalah `Tes notifikasi Web Push` dan isi pesan persis `Pesan test notifikasi`.
- Hasil uji Web Push membedakan konfigurasi VAPID tidak tersedia, akun/perangkat tidak tersedia, push diterima layanan, dan kegagalan; status diterima tidak diklaim sebagai bukti notifikasi sudah terlihat di perangkat.
- Pengiriman tes memakai service yang sama dengan job Web Push, mencatat status tanpa payload atau subscription secret, dan endpoint uji dilindungi otorisasi serta rate limit.
- Panel Uji Web Push Notifikasi ditampilkan sebelum diagnostik koneksi; tombol Uji Semua Koneksi berada tepat di bawahnya dan terpusat. Panel status serta kedua tombol memakai ikon, gradien, dan state hover/fokus yang konsisten.
- Hasil Web Push (accepted/skipped/failed) ditampilkan di dalam panel Uji Web Push Notifikasi, termasuk setelah request AJAX.
- Tombol Uji Web Push dan Uji Semua Koneksi mengirim POST AJAX, menampilkan loading/error, dan memperbarui hasil pada halaman tanpa reload; endpoint tetap menyediakan redirect fallback untuk browser tanpa JavaScript.
- Pemeriksaan mencakup koneksi database, serta uji tulis/baca/hapus key Redis dan objek privat sementara MinIO dengan konten acak.
- Proses worker tiap group yang memiliki job dan scheduler mencatat heartbeat melalui cache; heartbeat lebih lama dari 3 menit ditampilkan tidak siap.
- Objek sementara selalu dihapus pada jalur sukses maupun exception; status cleanup ditampilkan bila penghapusan gagal.
- Respons dan UI tidak memuat credential, endpoint, nama bucket, payload exception, atau data bisnis.
- Pemeriksaan hanya berjalan setelah aksi eksplisit operator, bukan setiap kali halaman dibuka.

## Batasan

- Heartbeat membuktikan proses worker/scheduler berputar baru-baru ini, bukan menjamin tidak ada job gagal atau bahwa seluruh queue kosong.
- Scheduler harus memproses jadwal sedikitnya sekali per menit agar heartbeat tetap segar.
