# Pemusatan dialog DateRangePicker mobile

- Requirement: popup rentang tanggal pada mobile harus berada tepat di tengah layar dan tidak tertutup atau terpotong.
- Perubahan: portal dialog ke `body` agar tidak terikat stacking/transform parent filter, pusatkan pada pusat visual viewport, dan pertahankan backdrop, scroll lock, preset, kalender, serta tombol OK.
- Verifikasi: MCP browser pada viewport 393 × 852 menghasilkan dialog 369 × 536 pada koordinat x=12, y=158; titik tengah dialog (196.5, 426.1) sama dengan titik tengah viewport. `git diff --check` dan build Vite.
- Risiko tersisa: posisi mengikuti ukuran visual viewport saat perangkat membuka keyboard atau mengubah zoom.
