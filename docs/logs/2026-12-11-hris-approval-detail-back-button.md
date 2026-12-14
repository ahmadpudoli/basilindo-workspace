# Tombol kembali detail persetujuan HRIS

- Requirement: tombol kembali ke daftar pada halaman detail persetujuan terlalu memakan ruang.
- Perubahan: ganti teks tombol dengan ikon panah kiri dalam tombol navigasi global beraksen biru; tambahkan `aria-label` dan tooltip “Kembali ke daftar”. URL tujuan dan perilaku navigasi tetap sama.
- Verifikasi: inspeksi Blade dan `git diff --check`.
- Risiko tersisa: tidak ada perubahan alur navigasi.
