# Tanggal dan waktu lengkap pengajuan lembur

- Form rincian lembur diubah menjadi dua input tanggal+waktu dan mendukung rentang lintas tengah malam.
- Validasi server dan client mensyaratkan waktu selesai lebih besar daripada waktu mulai.
- Menambahkan kolom nullable `end_date` pada rincian pengajuan dan backfill data lama dari `work_date`.
- Perhitungan durasi menggunakan rentang timestamp penuh; pemeriksaan bentrok mencakup lintas tanggal.
- Pemeriksaan konflik juga berjalan saat simpan draft, membandingkan semua rincian dalam pengajuan yang sama, dan mencakup status legacy `submitted` serta `pending_manager`, `pending_hr`, dan `approved`.
- Form create/edit kini menampilkan durasi pembulatan pada setiap rincian dan total sementara/total keseluruhan yang mengikuti konfigurasi pembulatan server.
- Menambahkan petunjuk untuk membagi rincian saat kategori Hari Kerja/Hari Libur berganti.
- Verifikasi: `php -l` pada seluruh file PHP yang diubah, kompilasi view Blade, `git diff --check`, dan migration pada database lokal `127.0.0.1` berhasil. Database production tidak disentuh.
- Pemeriksaan detail lokal untuk ID yang dilaporkan belum bisa dilakukan karena Tinker ditolak saat mencoba menulis riwayat PsySH di luar workspace. Risiko tersisa: uji UI mobile/browser dan test otomatis belum dijalankan.
