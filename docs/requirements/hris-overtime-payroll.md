# Requirement pencatatan lembur ke penggajian HRIS

## Tujuan

Memberi Finance satu tempat untuk mengelola periode penggajian dan mencatat rincian lembur yang sudah disetujui ke periode yang tepat, dengan cakupan perusahaan dan jejak perubahan yang dapat ditinjau.

## Acceptance criteria

- Menu “Keuangan” berada di bawah HRIS sejajar dengan “Manajemen Kehadiran”; menu ini memuat halaman “Penggajian”.
- Akses halaman dan aksi payroll memakai permission HRIS payroll tersendiri. Finance hanya melihat periode dan data dari perusahaan yang berada dalam scope aksesnya; `super_admin` dapat mengakses seluruh perusahaan.
- Finance dapat membuat periode untuk satu perusahaan dengan nama, tanggal mulai, dan tanggal akhir. Periode dengan rentang tumpang tindih pada perusahaan yang sama ditolak.
- Periode payroll tidak menyimpan atau menampilkan kebijakan penanganan lembur terlambat; kelayakan pencatatan ditentukan hanya oleh tanggal persetujuan final HR (`hr_approved_at`).
- Rentang tanggal periode tidak dapat diubah setelah terdapat rincian lembur yang tercatat. Sebelum pencatatan, perubahan rentang memperbarui daftar pengajuan eligible berdasarkan `hr_approved_at`; pengajuan di luar rentang tidak tampil pada daftar belum dicatat.
- Periode berstatus ditutup tidak dapat diedit. Perubahan hanya dapat dilakukan setelah periode dibuka kembali oleh pengguna yang berwenang; backend menolak update langsung pada periode tertutup.
- Menu aksi daftar periode menyediakan opsi Cetak hanya untuk pengguna dengan permission `print_hris_overtime`; aksi Edit hanya tersedia untuk periode terbuka dan pengguna dengan permission pengelolaan payroll.
- Saat dialog edit periode dibuka, nama dan rentang tanggal saat ini langsung terisi pada kontrol form, termasuk tampilan tanggal Workspace.
- Penyimpanan edit periode dikirim melalui AJAX. Pesan berhasil tampil setelah perubahan tersimpan dan tabel periode dimuat ulang tanpa refresh penuh; pesan gagal/validasi tampil pada dialog edit.
- Halaman periode menarik rincian dari pengajuan lembur berstatus `approved` berdasarkan tanggal persetujuan final HR (`hr_approved_at`) yang berada dalam rentang tanggal periode. Tanggal kerja tetap ditampilkan sebagai tanggal pelaksanaan lembur, bukan sebagai penentu periode payroll.
- Form pembuatan dan edit periode serta detail payroll menampilkan accordion informasi tentang acuan tanggal penarikan. Pada form edit, informasi juga menjelaskan perubahan daftar eligible dan larangan mengubah rentang saat ada pencatatan.
- Finance memilih pengajuan lembur sebagai satu baris pada daftar belum dicatat. Baris dapat diexpand untuk melihat seluruh `overtime_request_entries`; saat dikonfirmasi, seluruh rincian eligible pada pengajuan tersebut dicatat ke periode. Sistem menyimpan referensi rincian, snapshot tanggal kerja dan durasi, pengguna pencatat, serta waktu pencatatan.
- Pada detail periode berstatus terbuka, pengguna dengan permission pengelolaan payroll dapat memakai tombol “Tarik & catat semua” untuk menarik seluruh rincian lembur berstatus disetujui yang belum dicatat pada rentang/perusahaan periode tersebut; aksi meminta konfirmasi dan hanya mencatat data yang masih eligible saat transaksi dijalankan.
- Penarikan seluruh lembur disetujui berjalan atomik, mematuhi company scope, mengunci periode terbuka, mencatat event audit yang sama seperti pencatatan pilihan, dan tidak membuat event bila tidak ada rincian eligible.
- Satu rincian lembur hanya boleh dicatat ke satu periode. Constraint database dan transaksi mencegah pencatatan ganda saat ada permintaan bersamaan.
- Periode dapat ditutup setelah ditinjau. Periode tertutup tidak menerima pencatatan baru sampai Finance membukanya kembali dengan alasan wajib. Membuka kembali periode, menutup periode, membuat periode, dan mencatat rincian menghasilkan event audit berisi actor, waktu, jenis event, dan metadata ID non-rahasia.
- Pengguna dapat meninjau daftar rincian yang telah dicatat pada periode. Pencatatan tidak mengubah status persetujuan lembur dan tidak menghitung nominal payroll.
- Pada daftar rincian payroll yang sudah dicatat, kolom Pengajuan menampilkan tanggal pengajuan efektif (tanggal kirim ulang terakhir, atau tanggal pengajuan awal) dan tanggal persetujuan HR di bawah nomor pengajuan. Draft lama memakai `created_at` sebagai fallback saat tanggal pengajuan belum tersedia.
- Pada daftar lembur disetujui yang belum dicatat, kolom Pengajuan menampilkan tanggal pengajuan efektif di bawah nomor pengajuan; tanggal persetujuan HR tetap ditampilkan pada kolom Disetujui HR.
- Pada daftar pengajuan lembur karyawan dan halaman detail pengajuan, tampilkan status pencatatan payroll hanya setelah status pengajuan `approved` (persetujuan final HR). Status dihitung dari rincian pengajuan yang terhubung ke tabel pencatatan payroll; tampilkan `Belum dicatat`, `Sudah dicatat`, atau `Sebagian dicatat` untuk kondisi data parsial, serta nama periode terkait jika sudah ada pencatatan.
- Kedua tabel merangkum satu pengajuan dalam satu baris yang dapat diexpand menjadi tabel rincian. Tabel rincian menampilkan tanggal, jam, jenis hari, uraian, dan durasi; aksi pembatalan seluruh rincian tersedia pada baris ringkasan pengajuan tercatat.
- Label jenis hari pada tabel rincian memakai badge gradasi: merah untuk Hari Libur, hijau untuk Hari Kerja, dan biru untuk Akhir pekan.
- Pada daftar yang belum dicatat, kontrol pilih pengajuan berada di samping tombol ikon untuk membuka rincian. Checkbox memiliki state hover dan focus yang jelas.
- Pada daftar yang sudah dicatat, checkbox pengajuan juga berada di sisi kanan dekat kontrol rincian/pembatalan; pembatalan satuan ditampilkan sebagai tombol ikon yang tetap memiliki label aksesibilitas.
- Baris pengajuan yang dipilih diberi highlight yang terlihat dan konsisten pada tema terang maupun gelap; memilih atau melepas pilihan semua baris memperbarui highlight tanpa reload halaman.
- Highlight selected row menggunakan kelas/style global yang dapat dipakai ulang oleh tabel payroll lainnya.
- Highlight pilihan pada tabel tercatat memakai nuansa merah muda khusus, sedangkan checkbox baris berada paling kanan setelah tombol Batalkan.
- Pencarian, sorting, dan pagination daftar tercatat bekerja pada tingkat pengajuan, sementara metrik durasi dan jumlah rincian tetap menghitung baris rincian payroll.
- Kolom total durasi pada kedua tabel menampilkan durasi keseluruhan dan pecahan durasi untuk hari kerja serta hari libur berdasarkan jenis hari tiap rincian lembur.
- Finance dapat membatalkan pencatatan per pengajuan ketika periode terbuka. Satu aksi membatalkan seluruh rincian pengajuan pada periode itu, menyediakan semuanya kembali pada daftar belum dicatat, dan menambahkan satu event audit dengan ID pengajuan serta rincian yang dibatalkan.
- Pada tabel rincian tercatat, pengguna dengan permission pengelolaan payroll dapat memilih beberapa pengajuan sekaligus dan membatalkan pencatatannya secara massal melalui AJAX; aksi pembatalan satuan pada setiap baris tetap tersedia. Pemrosesan massal harus atomik, terbatas pada periode terbuka dan periode yang dapat diakses, serta menghasilkan event audit yang memuat ID pengajuan/rincian terkait.
- Kedua tabel detail periode payroll memuat pencarian, sorting, pagination, reset, dan perubahan jumlah baris 10/25/50/100 melalui AJAX tanpa reload penuh. State filter tetap dipertahankan pada query string dan browser history.
- Pencatatan dan pembatalan juga memakai AJAX. Setelah aksi berhasil, kedua daftar dimuat ulang dari server tanpa reload penuh agar perubahan status pencatatan konsisten.
- Form menggunakan validasi client-side dan server-side; daftar periode dan kedua tabel detail menyediakan filter relevan, pagination standar 10/25/50/100, sorting server-side, serta state melalui query string.
- Halaman utama Penggajian hanya menampilkan tabel daftar periode dan tombol tambah periode; setiap baris menyediakan aksi detail dan edit.
- Daftar periode memakai filter, sorting, reset, pagination, dan pilihan jumlah baris berbasis AJAX dengan state query string, browser history, loading/error state, serta markup/handler tabel global Workspace.
- Form tambah periode dibuka melalui dialog, divalidasi di browser dan server, lalu dikirim secara asynchronous. Saat berhasil, pengguna diarahkan ke halaman detail periode yang baru dibuat; saat gagal, pesan validasi tampil pada field di dalam dialog.
- Detail periode menggunakan URL tersendiri dan memuat ringkasan, rincian lembur yang dapat dicatat, serta rincian yang sudah dicatat. Navigasi kembali ke daftar periode tersedia.
- Detail periode memiliki hierarki visual yang jelas: ringkasan periode, empat metrik status/durasi, panel acuan persetujuan final, dan tabel terpisah untuk rincian belum/sudah dicatat; tampilan responsif mengikuti token visual Workspace termasuk mode gelap.
- Status Ditutup pada detail periode menggunakan badge merah muda, baik di area aksi maupun kartu ringkasan status; badge tetap terbaca pada tema terang dan gelap.
- Panel ringkasan detail periode dibuat compact dengan padding, jarak, tinggi kartu metrik, serta ukuran teks dan tombol yang proporsional.
- Ringkasan detail periode menggunakan layout compact agar tabel menjadi fokus utama.
- Pengguna harus memiliki permission `print_hris_overtime` dan akses melihat periode untuk membuka pratinjau cetak berisi informasi periode, rekap durasi tercatat per karyawan (hari kerja, hari libur, total), tabel rincian per karyawan, tanggal cetak, dan nama pencetak; pratinjau mendukung cetak browser/simpan PDF. Tombol disembunyikan tanpa permission dan endpoint tetap menolak akses langsung.
- Kolom jenis hari pada tabel rincian pratinjau cetak memakai badge warna yang konsisten dan tetap terbaca saat dicetak: hijau untuk Hari kerja dan merah muda untuk Hari libur.
- Informasi periode pada pratinjau cetak menampilkan status saat dicetak dengan label Terbuka atau Ditutup dan badge berwarna, sehingga salinan cetak mencatat status periode pada waktu tersebut.
- Detail periode menyediakan tombol riwayat audit yang membuka dialog berisi event perubahan periode: pembuatan, perubahan rentang, pencatatan/pembatalan lembur, penutupan, dan pembukaan kembali, termasuk waktu, pelaku, ringkasan metadata, serta alasan bila tersedia.
- Event penambahan atau pembatalan pencatatan menampilkan rincian lembur terkait dalam accordion sederhana yang tertutup secara default, termasuk tanggal, nomor pengajuan, karyawan, jam, jenis hari, durasi, dan uraian pekerjaan.
- Dialog riwayat audit memakai header beraksen pastel, timeline event compact dengan warna lembut per jenis aktivitas, serta tinggi terbatasi dengan scroll internal agar tetap mudah dipindai.
- Riwayat audit payroll hanya dapat dibuka dengan permission granular `view_hris_payroll_audit_trail` dan akses subject periode dalam company scope; akses melihat atau mengelola payroll saja tidak otomatis memberikan akses audit. Controller/service memeriksa otorisasi sebelum query event, dan Blade hanya menampilkan tombol bagi pemegang permission.
- Permission `view_hris_payroll_audit_trail` diberikan kepada `super_admin` dan `finance_admin`; role assignment dapat diubah melalui Pengaturan Role. Tampilan audit menyediakan empty, loading, dan error state.
- Verifikasi audit periode mencakup akses tanpa permission, akses dengan permission pada company scope yang sah, dan penolakan periode di luar scope.

## Asumsi dan batas lingkup

- Tanggal persetujuan final HR menentukan periode payroll, bukan tanggal pengajuan atau tanggal kerja. Tanggal kerja tetap menjadi data pelaksanaan lembur.
- Persetujuan final HR adalah tahap `hr` pada workflow lembur (`hr_approved_at`). Pengajuan yang disetujui di luar rentang periode tidak ditarik ke periode tersebut.
- Periode payroll di tahap ini merupakan register rekonsiliasi operasional. Perhitungan nominal, potongan, ekspor payroll, pembayaran, dan integrasi sistem gaji berada di luar lingkup.
- Periode dalam satu perusahaan tidak boleh tumpang tindih agar penentuan periode tidak ambigu. Buka kembali periode tetap tersedia sebagai kontrol koreksi yang terotorisasi, terpisah dari pemilihan tanggal penarikan.
