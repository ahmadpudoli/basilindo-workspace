# Requirement ringkasan reimbursement dan cash advance

## Tujuan

Menyajikan ikhtisar pengajuan biaya karyawan yang mudah dibaca pada desktop dan mobile, dengan pemisahan tipe pengajuan dan batas akses sesuai perusahaan pengguna.

## Acceptance criteria

- Pada halaman `view=summary`, pencarian, semua filter, Reset, sorting, dan pagination memuat ulang data tabel melalui AJAX tanpa reload halaman; query string/browser history dipertahankan dan GET biasa tetap menjadi fallback.
- Response AJAX ringkasan memperbarui isi tabel dan KPI yang dihitung dari hasil filter yang sama, menampilkan loading/error pada area tabel, serta membatalkan request lama.
- Panel filter ringkasan menggunakan class global `.workspace-list-filter-form--claim-summary` dengan grid responsif berbasis field semantik; pada desktop lebar Kata kunci diberi ruang lebih besar, sedangkan rentang tanggal dan nominal tetap cukup lebar dan tombol aksi berada di dalam panel.
- Pada tampilan mobile Ringkasan Reimbursement/Cash Advance, panel Filter data tertutup secara default agar area ringkasan dan daftar lebih mudah terlihat; pengguna dapat membukanya melalui tombol panel. Pada desktop panel filter tetap terbuka. Field filter ditata responsif tanpa grid posisi desktop yang membuat field bertumpuk atau menyisakan input Rentang Tanggal sempit.
- Grid filter Ringkasan Reimbursement/Cash Advance menyusun ulang field secara semantik setelah dua input tanggal digabung menjadi DateRangePicker; tidak boleh ada slot kosong bekas Periode sampai, dan field nominal, jumlah baris, serta aksi bergeser mengisi ruang yang tersedia pada desktop/tablet/mobile.
- Filter periode pada Ringkasan Reimbursement menggunakan shared DateRangePicker yang sama dengan halaman Pengajuan Saya, dengan preset Hari Ini, Kemarin, 7 Hari Terakhir, 30 Hari Terakhir, Bulan Ini, Bulan Lalu, Tahun Ini, Tahun Lalu, dan Rentang Kustom. Default adalah Bulan Ini (awal bulan sampai hari ini), dan label/preset, tanggal awal, serta tanggal akhir tersinkron setelah AJAX/reset.
- Tabel Ringkasan Reimbursement menyediakan pilihan Tabel/Kartu pada semua ukuran layar. Tabel menjadi default; pilihan pengguna disimpan pada browser, tetap aktif setelah pencarian/filter/pagination AJAX, dan mode Tabel di mobile menggunakan tabel lebar dengan scroll horizontal.
- Reset pada ringkasan mengembalikan semua field, termasuk tanggal periode dan multiselect, ke nilai default dan tetap mempertahankan tab Reimbursement/Cash Advance.
- Route ringkasan Reimbursement dan Cash Advance hanya menampilkan tipe yang dipilih.
- Ringkasan hanya mengambil klaim dari perusahaan yang dapat diakses pengguna; `super_admin` dapat melihat seluruh perusahaan sesuai hak aksesnya.
- Klaim berstatus `draft` tidak muncul di daftar, metrik, opsi status, atau hasil filter ringkasan.
- Filter Status pengajuan dan Status pembayaran terpisah. Status pengajuan mengikuti tipe workflow; status pembayaran hanya untuk Reimbursement, bernilai `null` sebelum approval lengkap, otomatis `pending_payment` setelah disetujui, dan menjadi `paid` setelah Finance mencatat pembayaran.
- Status `pending_payment` dan `paid` tidak menjadi nilai `status` pengajuan; status pengajuan Reimbursement tetap `approved` setelah dibayar. Cash Advance tidak menggunakan status pembayaran Reimbursement.
- KPI menampilkan total pengajuan beserta nilainya, jumlah dan nilai pengajuan dalam proses, jumlah dan nilai yang disetujui (atau selesai untuk Cash Advance), serta jumlah dan nilai pengajuan ditolak. Nilai dikelompokkan per mata uang tanpa menjumlahkan mata uang berbeda; status proses berwarna kuning, disetujui hijau, dan ditolak merah. Tidak ada kartu Total nominal terpisah.
- Ringkasan Reimbursement menambahkan KPI Menunggu pembayaran dan Dibayar. Masing-masing menampilkan jumlah klaim dan nilai per mata uang; Menunggu pembayaran menjumlahkan nilai pengajuan (`amount`), sedangkan Dibayar menjumlahkan nilai pembayaran aktual (`paid_amount`). Kedua KPI mengikuti seluruh filter ringkasan dan tidak ditampilkan pada Cash Advance.
- Enam KPI Reimbursement tampil dalam satu baris enam kolom pada layar lebar, lalu menyesuaikan menjadi tiga kolom pada tablet dan dua kolom pada layar kecil.
- Enam KPI pada Ringkasan Reimbursement dapat diaktifkan dengan mouse atau keyboard untuk menerapkan filter status yang sesuai melalui AJAX: Total menghapus filter status pengajuan/pembayaran, Dalam proses memilih status workflow yang masih berjalan, Disetujui memilih status `approved`, Ditolak memilih `rejected`, dan KPI pembayaran memilih `pending_payment` atau `paid` bersama status pengajuan `approved`. Filter lainnya tetap dipertahankan, dan page kembali ke halaman pertama.
- Tab Reimbursement pada daftar pribadi menampilkan enam KPI satu baris dengan jumlah dan total nilai per mata uang untuk Total, Dalam proses, Disetujui, Ditolak, Menunggu pembayaran, dan Dibayar; nilainya mengikuti filter aktif yang sama.
- Enam KPI pada tab Reimbursement pribadi dapat diaktifkan untuk menerapkan filter status pengajuan/pembayaran melalui AJAX sambil mempertahankan filter lain; KPI Total menghapus filter status.
- Tabel pengajuan menampilkan identitas karyawan, nomor pengajuan, perusahaan, tanggal, tujuan, kategori, referensi project jika ada, nominal, Status pengajuan, Status pembayaran, dan tautan detail yang diotorisasi.
- Kolom Pengajuan memiliki lebar minimum 195 px agar nomor pengajuan tampil satu baris pada desktop. Lebar identitas Karyawan/Perusahaan dan Tujuan/Referensi juga dipertahankan agar judul tidak bertumpuk dan konten referensi tetap terbaca. Pada viewport mobile, baris tabel berubah menjadi kartu berlabel dan tidak menimbulkan scroll horizontal.
- Kolom Aksi memiliki inset kanan yang cukup pada desktop dan mobile agar tombol tidak menempel pada tepi kartu.
- Daftar dan metrik mengikuti periode, perusahaan, kedua status, kategori, kata kunci, rentang nominal, serta pagination yang dipilih; filter dipertahankan di query string.
- Periode dan tanggal di bawah nomor Pengajuan memakai tanggal pengajuan efektif (`revision_submitted_at`, lalu `submitted_at`, dengan `created_at` sebagai fallback draft); klaim yang dikirim ulang menampilkan label Dikirim ulang.
- Status pengajuan Disetujui/Selesai menampilkan tanggal persetujuan terakhir di bawah badge; status pembayaran Dibayar menampilkan tanggal `paid_at` di bawah badge pembayaran.
- Ringkasan Reimbursement dan Cash Advance menyediakan filter riwayat “Disetujui oleh saya”/“Ditolak oleh saya” berdasarkan event approval (`approve`/`reject`) oleh pengguna login; filter berlaku pada daftar, metrik, dan pagination bersama filter lainnya.
- Tampilan ringkasan menggunakan tabel yang dapat digeser horizontal pada layar kecil, dengan pagination dan jumlah baris standar 10/25/50/100.
- Tabel memakai lebar kolom eksplisit; Status dibatasi sekitar 10% dan Aksi mendapat sekitar 10% agar tombol tetap muat. Label status panjang membungkus di dalam kolom.
- Kolom Aksi hanya menampilkan tombol dropdown ikon tiga titik vertikal yang dirender sebagai SVG inline; menu bergaya modern menyediakan ikon SVG untuk detail dan cetak.
- Menu Cetak hanya muncul untuk reimbursement yang sudah memenuhi seluruh syarat izin cetak dan dibuka pada tab baru.
- Menu aksi ditempatkan pada document body dengan posisi viewport agar tidak terpotong container tabel/scroll, dan menyesuaikan posisi saat viewport bergulir atau berubah ukuran.
- Empty state menjelaskan bahwa tidak ada pengajuan pada filter yang aktif dan draft memang tidak ditampilkan.
- Header ringkasan compact dengan aksen warna, empat metrik disatukan dalam satu panel tipis, dan form filter memakai grid responsif dengan tombol Reset/Terapkan sejajar.
- Header ikhtisar tidak menampilkan badge nama perusahaan; filter Perusahaan menyediakan multi-select dropdown yang hanya berisi perusahaan dalam scope pengguna dan mempertahankan pilihan melalui query string.
- KPI ringkasan memakai class global `workspace-overtime-summary-panel` dan `workspace-overtime-summary-card` yang sama dengan halaman cuti/lembur; varian empat metrik menampilkan divider yang jelas pada layar kecil.
- Panel KPI ringkasan reimbursement/cash advance memakai komponen global `workspace-mobile-kpi-panel`, dapat dibuka dan ditutup pada mobile dengan kondisi awal collapsed; pada desktop KPI selalu tampil tanpa toggle.
- Saat terbuka di mobile, panel KPI memiliki ruang 8px di atas, 10px di sisi, dan 10px di bawah antara header toggle/container dan kartu metrik.
- Tombol Reset dan Terapkan berdempetan sebagai satu grup aksi.
- Pencarian kata kunci menyaring nama karyawan, nomor pengajuan, label/kode status, dan kategori rincian.
- Filter rentang nominal minimum/maksimum menyaring total pengajuan, memvalidasi nilai numerik non-negatif, dan mengikuti seluruh agregat serta pagination.
- Filter disusun dalam dua baris di desktop lebar dan membungkus pada viewport yang lebih sempit.
- Filter Status pembayaran hanya tersedia pada ringkasan Reimbursement. Cash Advance tidak merender kontrol tersebut dan menata ulang field lain dalam grid desktop dua baris.
- Pada ringkasan Reimbursement di desktop lebar, filter periode, nominal minimum/maksimum, dan jumlah baris memiliki lebar kolom seragam; tombol Reset/Terapkan berada pada baris kedua bersama field tersebut.
- Periode tanggal pada filter terisi otomatis dari awal bulan berjalan hingga hari ini, selaras dengan rentang pada ikhtisar.
- Tombol Reset/Terapkan berada tepat setelah kolom nominal maksimum pada desktop lebar.
- Pada layar kecil, tabel tetap dapat digulir horizontal tanpa kolom kategori, nominal, status, dan aksi saling menimpa; tombol aksi dan dropdown menu memakai ukuran compact.
- Ringkasan Reimbursement menyediakan aksi Catat pembayaran hanya bagi `finance_admin` dan `super_admin`, serta hanya pada pengajuan berstatus disetujui dan menunggu pembayaran.
- Pencatatan pembayaran dilakukan melalui modal pada halaman ringkasan dan dikirim dengan AJAX; validasi dan otorisasi server tetap berlaku, hasil sukses memperbarui status pembayaran di baris tanpa navigasi, dan pengguna dapat lanjut ke pembayaran berikutnya.
- Setelah validasi client lolos, tampilkan indikator loading selama pemrosesan/kompresi bukti dan pengiriman AJAX, lalu sembunyikan setelah response server diterima, baik berhasil maupun gagal.
- Nominal pembayaran memakai format lokal Indonesia (`id-ID`) dengan dua angka desimal. Saat fokus untuk diedit, pemisah ribuan dihilangkan dan input hanya menerima angka serta satu koma desimal; saat fokus keluar, format lokal diterapkan kembali. Jika berbeda dari total pengajuan, tampilkan informasi tepat di bawah input dan minta konfirmasi melalui modal konfirmasi Workspace sebelum mengirim; server tetap memvalidasi nominal sebagai angka positif dan menolak selisih jika penanda konfirmasi tidak dikirim.
- Pencatatan pembayaran mengunci pengajuan di dalam transaksi agar dua permintaan bersamaan tidak menghasilkan pencatatan pembayaran ganda.
- Pada mode ringkasan hanya ada satu tabel ringkasan; aksi Catat pembayaran dari menu baris membuka popup. Tidak ada route/halaman pencatatan pembayaran terpisah.
- Popup mewajibkan Tanggal pembayaran dan menandainya sebagai field wajib; default awal memakai tanggal hari ini.
- Popup mewajibkan unggah bukti pembayaran (JPEG, PNG, WebP, atau PDF) dengan batas file tersimpan/terkirim maksimum 5 MB. Pemilih file bergaya thumbnail menampilkan gambar, nama, ukuran, serta aksi ganti/hapus, sedangkan PDF menampilkan penanda file. Gambar dikompresi di browser sebelum upload; bukti disimpan di disk privat dengan object key acak, sedangkan ID bukti manual tetap opsional dan terpisah.
- Validasi client memeriksa field wajib termasuk tanggal pembayaran, metode, kelengkapan bank untuk transfer, nominal positif, format tanggal, panjang teks, tipe file, dan ukuran sebelum mengirim. Server mengulang validasi otorisasi/scope, field, nominal positif, tipe/ukuran file dan status klaim.

## Keputusan

Nominal total dikelompokkan per mata uang karena kurs konversi tidak tersedia pada data pengajuan. Scope memakai relasi perusahaan user yang telah dipakai route ringkasan saat ini.
