# Perataan kanan popup modul dan notifikasi

## Perubahan

- Popup modul dan notifikasi pada layar kecil kini memakai posisi fixed dengan jarak kanan 12 px dari viewport.
- Menghapus offset margin negatif yang sebelumnya menggeser popup ke kanan dari pemicu.
- Memperluas aturan posisi ke viewport mobile sampai 768 px dan memakai ukuran border-box agar border tidak menambah lebar popup.
- Menempatkan tepi atas popup modul/notifikasi sejajar dengan tepi bawah tombol pemicu pada topbar mobile.
- Posisi desktop tetap mengikuti tombol pemicu melalui alignment dropdown yang sudah ada.

## Verifikasi

- Build Vite berhasil.
- Di Chrome mobile MCP pada viewport 393 px, popup modul terukur dari x=71 px sampai x=381 px; popup notifikasi dari x=21 px sampai x=381 px. Keduanya berada dalam viewport 393 px dengan jarak kanan 12 px.
- Pada topbar 72 px dan tombol 40 px, posisi atas popup modul/notifikasi dihitung ke 56 px agar sejajar dengan tepi bawah tombol pemicu.
- `git diff --check` berhasil.
