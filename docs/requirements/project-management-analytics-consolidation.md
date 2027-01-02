# Konsolidasi analitik Project Management

## Tujuan

Project Management hanya menyediakan satu halaman untuk metrik aktivitas pengguna agar navigasi tidak memiliki dua tujuan dengan isi yang sama.

## Requirement

- Pertahankan halaman **Kontribusi pengguna** yang menampilkan jumlah komentar, perubahan status tugas, dan total aktivitas per pengguna.
- Hapus menu, route, dan aksi halaman **Leaderboard** yang menyajikan metrik yang sama dengan urutan berbeda.
- Data komentar dan riwayat perubahan status tetap disimpan; konsolidasi hanya menghapus halaman duplikat.
- Tidak diperlukan perubahan skema database atau migration.

## Acceptance criteria

- Navigasi Project Management menampilkan Kontribusi pengguna dan tidak menampilkan Leaderboard.
- Route `/workspace/project-management/leaderboard` tidak lagi tersedia.
- Halaman Kontribusi pengguna tetap menampilkan jumlah komentar, perubahan status, dan total aktivitas.
- Data kontribusi yang sudah tersimpan tidak berubah.
