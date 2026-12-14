# Requirement ringkasan lembur HRIS

## Tujuan

Memudahkan peninjauan pengajuan lembur pada cakupan perusahaan yang diizinkan, dengan filter yang konsisten dan tampilan responsif.

## Acceptance criteria

- Pada tab Per pengajuan, nomor menampilkan tanggal pengajuan efektif di bawahnya, status Disetujui HR/Ditolak menampilkan tanggal keputusan, dan kolom Status pencatatan payroll menunjukkan Belum dicatat/Sebagian dicatat/Sudah dicatat hanya untuk pengajuan yang disetujui. Jika ada pencatatan, tampilkan periode dan waktu pencatatan terakhir.
- Kolom Jadwal tidak ditampilkan karena jumlah rincian/jadwal sudah disampaikan pada kolom Realisasi.
- Pada rincian expandable tab Rekap per karyawan, setiap pengajuan menampilkan informasi tanggal pengajuan, tanggal keputusan, serta status/periode/waktu pencatatan payroll yang sama.

- Panel ringkasan menampilkan total pengajuan, pengajuan dalam proses, dan durasi lembur disetujui dalam satu panel compact berwarna; metrik ditampilkan datar dengan pemisah halus tanpa kartu bersarang atau bingkai warna per status.
- Tinggi panel desktop dan mobile dijaga compact dengan padding dan tinggi minimum metrik yang ringkas.
- Header ikhtisar menempatkan tanggal dan judul pada satu baris ringkas, tanpa paragraf pengantar yang mengulang fungsi filter.
- Latar panel memakai token global `--workspace-kpi-panel-background` yang sama dengan panel KPI Workspace; teks navy dan pemisah tetap netral.
- Pada tata letak mobile dua kolom, pemisah vertikal dan horizontal harus terlihat jelas di antara metrik.
- Pada mobile, panel dapat diciutkan/dibuka melalui kontrol ringkasan dan terbuka secara default; di desktop panel tetap tampil tanpa kontrol tambahan.
- Filter mendukung pencarian server-side berdasarkan nama karyawan, NIP/nomor karyawan, dan nomor pengajuan.
- Filter perusahaan dan status mendukung pilihan berganda melalui dropdown dan hanya menawarkan pilihan yang berada dalam scope akses pengguna.
- Pada mobile, dropdown perusahaan/status tetap tampil utuh di luar batas panel Filter yang diciutkan/dibuka, tanpa terpotong oleh radius atau overflow panel.
- Filter riwayat approval menyediakan “Disetujui oleh saya” dan “Ditolak oleh saya”, masing-masing hanya menampilkan pengajuan lembur yang memiliki event `approve` atau `reject` oleh pengguna login pada tahap atasan atau HR; filter ini dapat dipakai bersama filter tanggal, perusahaan, status, kata kunci, sorting, dan pagination.
- Periode mulai default ke 1 Januari tahun berjalan dan periode akhir default ke hari ini; filter tanggal, perusahaan, status, kata kunci, dan pagination bekerja bersama.
- Filter periode menggunakan Date Range Picker bersama seperti Pengajuan Saya, dengan preset Hari Ini, Kemarin, 7 Hari Terakhir, 30 Hari Terakhir, Bulan Ini, Bulan Lalu, Tahun Ini, Tahun Lalu, dan Rentang Kustom; dua kalender ditampilkan berdampingan pada layar lebar. Default rentang awal tetap mengikuti tab (tahun berjalan untuk Per pengajuan, bulan berjalan untuk Rekap per karyawan) sampai hari ini.
- Tabel menampilkan karyawan/NIP, nomor pengajuan, perusahaan, realisasi (jumlah rincian dan rentang tanggal), jam, durasi, status, dan aksi dengan lebar kolom proporsional serta scroll horizontal pada layar kecil. Tabel Per pengajuan mempertahankan lebar minimum 1060px dan memakai layout kolom otomatis agar header serta isi tidak bertumpuk atau keluar dari kolom pada mobile. Rentang filter tanggal mengevaluasi tanggal realisasi rincian lembur.
- Kolom aksi memakai tombol dropdown compact berikon tiga titik vertikal dengan menu Lihat detail.
- Pagination memakai pilihan 10/25/50/100, default 10, dan state filter/sort dipertahankan pada query string. Sortir tanggal dan durasi berjalan server-side dengan indikator arah.
- Scope perusahaan dan izin summary tetap diperiksa server-side.
- Ringkasan menyediakan tab “Per pengajuan” dan “Rekap per karyawan” dengan permission `view_hris_overtime_summary` serta scope perusahaan yang sama; tidak ada permission/role baru.
- Rekap per karyawan mengelompokkan pengajuan berdasarkan karyawan pada filter periode dan filter lain yang sama, dengan pagination serta sorting server-side.
- Baris rekap menampilkan jumlah pengajuan, jumlah yang disetujui, dan total durasi rincian tanggal kerja dalam periode dari pengajuan berstatus `approved`; setiap baris dapat diperluas untuk meninjau detail pengajuan dan rincian tanggal kerja/status.
- State filter, tampilan tab, sorting, dan pagination dipertahankan melalui query string; detail pada grup hanya memuat karyawan dari hasil filter dan scope terotorisasi.
- Filter, Reset, sorting, pagination, dan perubahan jumlah baris memperbarui tabel melalui AJAX tanpa reload penuh. State filter dan halaman dipertahankan pada query string/browser history, request lama dibatalkan saat ada request baru, dan tabel menampilkan loading serta error state.
- Daftar pada kedua tab menyediakan pilihan Tabel/Kartu; default Tabel, preferensi tersimpan di browser, dan kartu menampilkan data secara ringkas serta responsif.
- KPI mengikuti filter yang diterapkan dan diperbarui bersama tabel pada respons AJAX. Endpoint GET biasa tetap merender halaman penuh sebagai fallback.
- KPI menampilkan jumlah pengajuan Total, Masih diproses, Disetujui, dan Ditolak. Semua KPI menampilkan akumulasi durasi rincian lembur dalam periode filter; angka proses berwarna kuning, angka disetujui hijau, dan angka ditolak merah.
- Pada tab “Rekap per karyawan”, jika parameter tanggal tidak diberikan, periode default adalah tanggal 1 bulan berjalan sampai hari ini. Periode pada URL atau filter yang dipilih pengguna tetap dipakai.

