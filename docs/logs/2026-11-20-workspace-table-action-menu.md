# Penyegaran dropdown aksi tabel global

- Tanggal: 2026-11-20
- Perubahan: Memadatkan lebar menu aksi tabel global menjadi sekitar 172px, merapatkan tinggi item dan tile ikon, serta menambahkan permukaan berlapis, aksen gradasi tipis, bayangan, hover, dan animasi masuk yang lebih halus. Tombol pemicu juga diberi state aktif yang lebih tegas.
- Aksesibilitas: Animasi menu dan transisi item dinonaktifkan untuk preferensi `prefers-reduced-motion`.
- Cakupan: Semua tabel yang memakai `.workspace-table-action-menu`.
- Verifikasi: `git diff --check`.
- Risiko tersisa: Tidak ada perubahan perilaku aksi atau otorisasi.
