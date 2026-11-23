# Keputusan pencatatan lembur ke penggajian HRIS

- **Status:** Accepted, diperbarui 2026-11-22.
- **Keputusan:** Pencatatan lembur payroll berada pada halaman Penggajian di grup Keuangan HRIS. Halaman mengelola periode per perusahaan dan pencatatan per rincian lembur yang mendapat persetujuan final HR.
- **Akses:** Permission payroll HRIS terpisah diberikan ke `finance_admin` dan `super_admin`; akses mengikuti company scope pengguna.
- **Tanggal acuan:** Tanggal persetujuan final HR (`hr_approved_at`) menentukan periode payroll. Tanggal kerja tetap disimpan dan ditampilkan sebagai tanggal lembur dilaksanakan. Pilihan kebijakan lembur terlambat dihapus.
- **Schema:** Kolom `payroll_periods.late_overtime_policy` dihapus lewat migration incremental setelah seluruh pemakaian runtime dihilangkan. Rollback mengembalikan kolom dengan nilai default historis `carry_forward`.
- **Alasan:** Pegawai mengajukan lembur setelah pelaksanaan; persetujuan final menandai kapan rincian siap diproses Finance. Pengambilan dapat diotomatisasi dan dideduplikasi, sementara keputusan final pencatatan tetap berada pada Finance dan mempunyai actor/time audit.
- **Batas:** Fitur ini tidak menghitung nominal, mengubah approval lembur, atau menjalankan pembayaran payroll.
- **Navigasi halaman:** Daftar periode menjadi halaman utama; detail periode memakai route tersendiri. Pembuatan periode memakai dialog dengan submit asynchronous dan mengarahkan pengguna ke detail setelah berhasil.
- **Alternatif ditunda:** Kalender payroll global per perusahaan, koneksi ke sistem payroll, dan proses koreksi nominal.
