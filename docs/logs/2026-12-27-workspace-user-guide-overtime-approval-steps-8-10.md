# Capture approval langkah 8–10 Tutorial Pengajuan Lembur

## Perubahan

- Langkah 8 memakai capture detail approval aktif dari akun Atasan. Kotak merah
  mengelilingi informasi/rincian pengajuan dan panel Tindakan approval.
- Langkah 9 memakai capture detail riwayat dari akun HR. Kotak merah menandai
  informasi pengajuan serta timeline yang memperlihatkan keputusan Atasan dan HR.
  Capture menampilkan pesan mode hanya-baca karena pengajuan sudah selesai.
- Langkah 10 tidak lagi memiliki capture.
- Nama karyawan, nomor pengajuan, NIP, perusahaan, dan nama approver disamarkan.

## Verifikasi

- Akun Atasan melihat satu pengajuan lembur menunggu tahap Atasan; capture diambil
  dari detail aktual tanpa menekan Setujui, Tolak, atau Minta revisi.
- Akun HR tidak memiliki antrean pengajuan yang menunggu tindakan. Capture langkah 9
  memakai detail riwayat aktual dari pengajuan yang telah disetujui HR dan dicatat
  selesai; halaman menyatakan riwayat dan hanya-baca.
- Capture diperiksa visual untuk kotak merah dan privasi identitas.
- Perubahan status pengajuan tidak dilakukan.

## Kondisi awal

- Data uji saat capture tidak menyediakan pengajuan `pending_hr`. Karena itu capture
  akun HR tidak dapat memperlihatkan panel keputusan aktif. Untuk menggantinya dengan
  capture aktif, diperlukan pengajuan uji yang sudah disetujui Atasan dan sedang
  menunggu HR; capture riwayat tidak menyiratkan bahwa keputusan masih diperlukan.

## Tindak lanjut — capture aktif HR

- Atas instruksi pengguna untuk memakai pengajuan dummy, satu pengajuan uji yang
  menunggu Atasan disetujui oleh akun Atasan agar masuk tahap `pending_hr`.
- Akun HR membuka detail pengajuan yang sama. Capture HR kini menampilkan status
  Menunggu HR dan panel Setujui/Tolak/Minta revisi, dengan kotak merah pada detail
  serta panel tindakan.
- Tidak ada keputusan HR yang dikirim. Pengajuan dummy dibiarkan menunggu HR setelah
  capture selesai.
- Capture langkah 9 menimpa aset riwayat HR sebelumnya; parameter cache gambar panduan
  diperbarui agar browser memuat gambar aktif yang baru.
