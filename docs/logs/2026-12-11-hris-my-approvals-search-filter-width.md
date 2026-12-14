# Lebar kolom pencarian Persetujuan Saya

- Requirement: kurangi lebar input pencarian pada filter Persetujuan Saya sebanyak 40% pada layar lebar.
- Perubahan: kolom pencarian desktop dipersempit sekitar 40%; tanggal, pilihan Tampilan, dan tombol aksi tetap memiliki ukuran semula dan bergeser ke kiri. Perubahan hanya berlaku pada breakpoint desktop, sehingga susunan mobile tetap mengikuti layout responsif yang ada.
- Verifikasi: `npm run build` dan `git diff --check`.
- Risiko tersisa: lebar aktual mengikuti ruang horizontal halaman; pada viewport desktop yang lebih sempit, lebar minimum kolom pencarian adalah 180px.
