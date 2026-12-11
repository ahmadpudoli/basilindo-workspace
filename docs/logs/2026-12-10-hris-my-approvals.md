# HRIS Pengajuan Saya — 2026-12-10

## Perubahan

- Menambahkan menu dan halaman Pengajuan Saya dengan tiga tab Cuti & Sakit, Lembur, serta Reimbursement & Cash Advance.
- Daftar menyaring assignment approval aktif serta event keputusan historis (`approve`, `reject`, `request_revision`) berdasarkan permission inbox, scope perusahaan akun, dan keterlibatan pengguna.
- Menambahkan KPI per tab dengan status domain yang sama seperti ringkasan, serta satuan hari cuti, durasi lembur, nominal klaim per mata uang, dan nilai pembayaran aktual.
- Detail riwayat diberi mode baca saja dan hanya dapat dibuka jika terdapat event keputusan oleh pengguna pada record itu.
- Menyamakan tipografi nomor pengajuan dan warna pill badge keterlibatan dengan pola tabel ringkasan Cuti, Lembur, dan Reimbursement.
- Membuat badge header timeline mengikuti status aktual record (misalnya Ditolak atau Disetujui), memperjelas label keputusan per tahap, dan menampilkan nama aktor pada setiap event.
- Memperjelas batas antar tab dengan panel terpisah, state aktif beraksen, badge hitungan kontras, dan dukungan scroll horizontal pada layar mobile.
- Menambah filter tanggal efektif pengajuan: Hari ini, Bulan ini (default), 7 hari terakhir, dan Kustom dengan tanggal mulai/akhir. Rentang ikut membatasi KPI dan badge jumlah tab serta tersimpan di query string/AJAX.
- Pencarian, sorting, tab, pagination dan jumlah baris memakai handler AJAX bersama serta mempertahankan state URL; endpoint tetap mendukung GET penuh.
- Tautan detail meneruskan state halaman Pengajuan Saya, dan tombol kembali hanya menerima URL lokal ke halaman tersebut.
- Menambahkan requirement dan checklist fitur.

## Verifikasi

- Pemeriksaan sintaks PHP pada controller terkait, kompilasi dan pembersihan Blade, route list untuk Pengajuan Saya, `node --check`, serta `git diff --check` berhasil pada perubahan riwayat.
- Test aplikasi tidak dijalankan.
