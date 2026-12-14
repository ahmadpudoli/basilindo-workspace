# Kolom tabel Ringkasan Lembur pada mobile

- Requirement: header dan nilai kolom tabel Per pengajuan tidak boleh bertumpuk atau keluar dari batas kolom pada layar kecil.
- Perubahan: gunakan modifier `.workspace-table-card--overtime` dan layout otomatis khusus tabel Per pengajuan, dengan lebar minimum 1060px agar tabel tetap dapat digeser secara horizontal dan konten memperoleh ruang yang proporsional.
- Verifikasi: inspeksi style pada MCP browser viewport mobile, `git diff --check`, dan build Vite.
- Risiko tersisa: tabel tetap membutuhkan scroll horizontal pada layar sempit sesuai perilaku mode Tabel.
