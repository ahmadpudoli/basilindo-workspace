# Requirement: Halaman Kesehatan Sistem Core

## Tujuan

Administrator dapat memastikan dependency utama dan proses latar belakang Workspace aktif dari halaman Pengaturan.

## Acceptance criteria

- Halaman berada di Core → Pengaturan dan hanya dapat dibaca dengan `view_system_health` atau role `super_admin`.
- Menjalankan diagnostik memerlukan `view_system_health` dan `test_system_connections`, atau role `super_admin`; POST dibatasi rate limit.
- Pemeriksaan mencakup koneksi database, serta uji tulis/baca/hapus key Redis dan objek privat sementara MinIO dengan konten acak.
- Proses worker tiap group yang memiliki job dan scheduler mencatat heartbeat melalui cache; heartbeat lebih lama dari 3 menit ditampilkan tidak siap.
- Objek sementara selalu dihapus pada jalur sukses maupun exception; status cleanup ditampilkan bila penghapusan gagal.
- Respons dan UI tidak memuat credential, endpoint, nama bucket, payload exception, atau data bisnis.
- Pemeriksaan hanya berjalan setelah aksi eksplisit operator, bukan setiap kali halaman dibuka.

## Batasan

- Heartbeat membuktikan proses worker/scheduler berputar baru-baru ini, bukan menjamin tidak ada job gagal atau bahwa seluruh queue kosong.
- Scheduler harus memproses jadwal sedikitnya sekali per menit agar heartbeat tetap segar.
