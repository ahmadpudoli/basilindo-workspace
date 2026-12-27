# Perbaikan langkah 3–4 Pengajuan Lembur

## Perubahan

- Capture langkah 3 diganti menjadi halaman detail pengajuan aktual. Kotak merah
  menandai ringkasan durasi/status, riwayat workflow, dan rincian realisasi pekerjaan.
- Capture langkah 4 diganti menjadi daftar Pengajuan Lembur dengan dropdown aksi
  baris terbuka pada pengajuan berstatus Disetujui HR dan sudah dicatat ke payroll.
  Kotak merah menandai baris contoh dan menu aksi “Lihat detail” serta “Cetak dokumen”.
- Pemetaan langkah spesifik menggantikan capture lama yang keliru menampilkan filter
  atau tabel ringkasan pada langkah pemeriksaan detail dan aksi.
- Nama karyawan, nomor pengajuan, perusahaan, NIP, dan approver pada capture detail
  diganti label contoh. Data aplikasi tidak diubah.

## Verifikasi

- Halaman fitur dibuka dengan akun uji Jhon Doe dari `user_test.txt` karena akun
  sebelumnya tidak menampilkan daftar pengajuan yang diperlukan.
- Dropdown dibuka melalui MCP dan tetap terbuka pada capture. Tidak ada item menu
  yang dipilih dan tidak ada tindakan bisnis yang dijalankan.
- Halaman panduan overtime diverifikasi di browser: langkah 3 dan 4 masing-masing
  memuat tepat satu gambar baru, dan seluruh lima gambar langkah berhasil dimuat.
- Capture diperiksa visual; nama akun di header juga disamarkan.
- Permintaan lanjutan memperbarui contoh langkah 4 dari status menunggu ke baris
  OT/LMS/CONTOH/0007 yang sudah disetujui dan dicatat ke penggajian.

## Risiko tersisa

- Capture mencerminkan kondisi data akun uji saat dibuat; daftar dapat berubah bila
  data uji diperbarui.
