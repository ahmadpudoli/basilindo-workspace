# Perbaikan capture pencarian Cuti & Sakit

Tanggal: 2026-12-27

## Perubahan

- Capture langkah 2 diganti dengan panel filter terbaru dari halaman Cuti & Sakit.
- Kotak merah menandai field Kata kunci, yang pada halaman menerima nama karyawan,
  NIP, atau nomor pengajuan.
- Memperbaiki pemetaan jalur capture agar langkah memuat aset PNG yang tersedia,
  bukan meminta file WebP yang tidak ada.
- Capture tidak menyertakan baris hasil/pengajuan sehingga tidak memuat identitas atau
  detail pengajuan pengguna.
- Versi URL aset capture diperbarui agar browser memuat gambar baru.

## Verifikasi

- Memeriksa halaman `/workspace/hris/leave-requests` melalui MCP Playwright dan
  memastikan placeholder pencarian cocok dengan teks langkah 2.
- Memeriksa capture secara visual: field Kata kunci dilingkari kotak merah dan kontrol
  filter lain tetap terlihat sebagai konteks.
- Membuka ulang topik panduan melalui MCP dan memastikan aset PNG termuat dengan alt
  text yang sesuai.
- Tidak menjalankan test suite.
