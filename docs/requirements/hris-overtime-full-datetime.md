# Tanggal dan waktu lengkap pada rincian lembur

## Kebutuhan

Setiap rincian lembur menyimpan tanggal dan waktu mulai serta tanggal dan waktu selesai. Rentang boleh melewati tengah malam. Jika rentang melewati pergantian kategori Hari Kerja/Hari Libur, pemohon membaginya menjadi rincian terpisah dan memilih kategori untuk tiap rincian.

## Kriteria penerimaan

- Form create, draft, revisi, dan edit menampilkan dua input tanggal+waktu.
- Form menampilkan durasi hasil pembulatan pada setiap rincian dan jumlah total dari semua rincian lengkap.
- Waktu selesai harus lebih besar dari waktu mulai, dengan validasi client dan server.
- Rincian lintas tengah malam dihitung durasinya sebagai satu rentang penuh dan konflik jadwal diperiksa memakai tanggal+waktu penuh.
- Pemeriksaan konflik berlaku saat menyimpan draft maupun mengirim, mencakup draft sendiri antar-rincian dan pengajuan berstatus `submitted`, `pending_manager`, `pending_hr`, atau `approved` milik karyawan yang sama.
- Tanggal selesai lama dibackfill dari tanggal mulai; data lama tetap dapat dibuka.
- Tampilan detail dan cetak menunjukkan tanggal pada kedua ujung rentang.
- Perubahan skema hanya berjalan pada database lokal saat dimigrasikan; database production tidak diverifikasi.
