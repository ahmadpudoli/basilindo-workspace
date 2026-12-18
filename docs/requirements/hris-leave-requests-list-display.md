# Pilihan Tampilan Daftar Cuti dan Sakit HRIS

## Tujuan

Pengguna dapat memilih tampilan Tabel atau Kartu pada daftar pengajuan cuti dan sakit.

## Cakupan

- `/workspace/hris/leave-requests`

## Kriteria penerimaan

- Toolbar Tabel/Kartu tersedia pada daftar Cuti & Sakit.
- Toolbar memakai `.workspace-table-view-toggle` serta atribut `data-workspace-table-view`, `data-workspace-table-view-root`, dan `data-workspace-table-view-storage` dengan handler global.
- Mode Tabel mempertahankan tabel dengan scroll horizontal pada layar sempit.
- Mode Kartu menampilkan setiap pengajuan sebagai kartu berlabel dengan garis pemisah penuh, tanpa kotak field individual.
- Teks nilai, label, dan badge tanggal di kartu mudah dibaca pada perangkat mobile.
- Jumlah kolom kartu responsif: empat pada desktop lebar, lalu tiga, dua, dan satu saat viewport menyempit.
- Menu aksi, detail pengajuan, dan pratinjau dokumen pendukung tetap dapat digunakan.
- Pilihan mode tersimpan di browser dan tetap berlaku setelah filter, Reset, sorting, serta pagination AJAX.
- Pada detail pengajuan, grup tombol Cetak dokumen dan Kembali rata kanan juga pada layar mobile.
- Aksi tambah pengajuan menggunakan label “Ajukan” dan berada di kanan blok judul/deskripsi dengan teks yang membungkus tanpa overflow pada layar sempit.
