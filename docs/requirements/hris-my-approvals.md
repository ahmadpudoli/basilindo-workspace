# Requirement Persetujuan Saya HRIS

## Tujuan

Menyediakan inbox terpadu berisi tugas aktif dan riwayat pengajuan HRIS yang pernah ditangani pengguna yang login, tanpa membuka daftar ringkasan perusahaan kepada approver yang hanya terlibat pada record tertentu.

## Acceptance criteria

- Judul halaman, judul browser, dan menu konsisten menggunakan `Persetujuan Saya`; menu tampil tepat di bawah `Approval Pengajuan` bagi pengguna dengan permission `view_hris_approvals` atau `super_admin`.
- Halaman memiliki tiga tab: `Cuti & Sakit`, `Lembur`, dan `Reimbursement & Cash Advance`; tab dipertahankan pada query string.
- Setiap tab memiliki batas visual yang jelas, state aktif yang kuat, dan badge jumlah yang terbaca; navigasi tab tetap responsif di layar sempit.
- Daftar memuat pengajuan aktif yang sedang menunggu tahap yang ditugaskan kepada pengguna login, serta pengajuan historis yang memiliki event keputusan (`approve`, `reject`, atau `request_revision`) oleh pengguna tersebut.
- Hasil harus memenuhi permission halaman, company scope pengguna, dan penugasan aktif atau bukti event keputusan milik pengguna, serta object-level authorization. Mengetahui URL/ID pengajuan tidak memberi akses.
- Pengajuan lintas perusahaan hanya terlihat bila perusahaan berada dalam scope pengguna dan pengguna sedang ditugaskan atau memiliki event keputusan pada record tersebut.
- Detail aktif menyediakan aksi keputusan sesuai workflow; detail historis bersifat read-only dan labelnya membedakan keterlibatan historis dari tugas aktif.
- Badge di header timeline menunjukkan status terkini pengajuan, sedangkan setiap aktivitas menyebut hasil keputusan dan tahap yang bertindak; riwayat tidak menampilkan label tahap aktif sebagai status saat ini.
- KPI setiap tab dihitung dari seluruh pengajuan aktif dan historis yang melibatkan pengguna (bukan hanya halaman pagination), mengikuti pencarian aktif, dan memakai satuan serta status domain yang sama dengan ringkasan terkait.
- Tab menampilkan KPI sesuai ringkasan masing-masing: status total/diproses/disetujui/ditolak dan hari cuti; status dan durasi lembur; serta status, nilai per mata uang, dan lifecycle pembayaran reimbursement/cash advance.
- Pencarian nama, nomor karyawan, dan nomor pengajuan serta pagination 10/25/50/100 memperbarui tabel dan KPI dengan AJAX tanpa reload. GET penuh tetap menjadi fallback; state filter, tab, sort, limit, dan halaman berada pada query string serta browser history.
- Tabel memakai `.workspace-list-filter-form`, `.workspace-table-card`, `.workspace-data-table`, `.workspace-list-pagination`, loading/error global, dan sorting server-side pada kolom yang dapat diurutkan.
- Pada desktop lebar, input rentang berukuran compact 320px. Kolom pencarian dipersempit sekitar 40% dari lebar sebelumnya, sementara Tampilan dan aksi bergeser ke kiri. Pada mobile, input rentang mengisi 100% lebar kolom dan ukuran pencarian tetap mengikuti layout mobile.
- Popup desktop memakai lebar compact hingga 660px; area kalender desktop dirapatkan agar dua bulan, preset, dan footer tetap sejajar tanpa ruang kosong berlebih di sisi kanan.
- Pengguna dapat memilih tampilan Tabel atau Kartu di desktop maupun mobile. Default adalah Tabel; pada layar sempit tabel memanjang dengan scroll horizontal. Pilihan disimpan pada browser. Tampilan Kartu ringkas dalam grid multi-kolom di layar lebar, memakai dua kolom informasi per kartu, lalu satu kolom pada viewport sangat sempit.
- Pada tampilan Tabel mobile, teks badge keterlibatan membungkus di dalam sel dan tidak boleh meluap ke kolom Diajukan.
- Lebar kolom tabel mobile ditetapkan per kolom agar ruang Diajukan dan Aksi proporsional serta tidak menyisakan jarak kosong berlebihan.
- Kolom nomor pengajuan memakai class tipografi yang sama dengan daftar ringkasan cuti, lembur, dan reimbursement; badge keterlibatan memakai bentuk pill dan warna status standar ringkasan.
- Detail dan aksi approval diarahkan ke workflow spesifik dan mengulang pemeriksaan penugasan aktif atau event historis, company scope, status saat ini, serta permission di server. Detail historis tidak boleh memproses keputusan baru.
- Tombol kembali dari detail yang dibuka melalui Pengajuan Saya mempertahankan tab, pencarian, sorting, jumlah baris, dan halaman sebelumnya.
- Tab kosong menampilkan empty state yang menjelaskan belum ada pengajuan yang melibatkan pengguna pada kategori tersebut.
- Filter tanggal memakai Date Range Picker v4.0.2 yang dipasang sebagai dependency exact-version dan dibundel lokal oleh Vite; tidak memuat CDN, jQuery, atau Moment. Picker bersama menyediakan preset Hari Ini, Kemarin, 7 Hari Terakhir, 30 Hari Terakhir, Bulan Ini, Bulan Lalu, Tahun Ini, Tahun Lalu, serta Rentang Kustom; default halaman ini Bulan Ini. Pemilihan rentang memakai dua kalender yang berdampingan pada layar lebar dan tombol Terapkan. Picker ini hanya memilih tanggal (tanpa waktu). Rentang menggunakan tanggal pengajuan efektif dan diterapkan ke jumlah tab, KPI, dan hasil tabel.
- Browser mengirim rentang tanggal sebagai parameter filter biasa; validasi Laravel tetap menjadi batas kepercayaan. Tanggal khusus wajib valid dengan format `Y-m-d`, dan tanggal akhir tidak boleh lebih awal dari tanggal mulai.
- Pilihan tanggal tampil pada input dan tersimpan sebagai filter tertunda setelah preset/rentang dipilih; tombol `Terapkan` memuat hasil, tombol `Batal` mengembalikan rentang sebelumnya.
- Preset yang diterapkan harus tetap memakai identitas presetnya di request server; Bulan Lalu memakai bulan kalender sebelumnya, Tahun Ini memakai 1 Januari sampai hari ini, dan Tahun Lalu memakai 1 Januari sampai 31 Desember tahun sebelumnya.
- Input rentang menampilkan pilihan sementara segera setelah preset/rentang dipilih; tombol Terapkan tetap menjadi satu-satunya pemicu request. Header panel filter mobile mempertahankan sudut atas membulat saat popover terbuka.
- Pada layar mobile, date picker tampil sebagai dialog tetap tepat di pusat viewport (tidak mengikuti posisi input maupun menggeser pusat karena navbar), dengan backdrop; scroll halaman terkunci saat dialog terbuka, sementara preset dan kalender dapat digulir di dalam dialog.
- Dialog date picker dan backdrop tetap tersembunyi saat halaman/filter dimuat atau viewport berubah; dialog hanya terbuka setelah pengguna memilih field rentang tanggal.
- Pada Safari iOS, dialog pertama kali dibuka harus langsung memakai layout dialog mobile penuh yang sama seperti pembukaan berikutnya; dialog tidak boleh sempat tertinggal pada posisi popover preset di tepi layar.
- Tombol `OK` pada dialog mobile hanya menerapkan rentang ke input filter lalu menutup dialog; pencarian hanya berjalan setelah tombol `Terapkan` pada panel filter ditekan. `Batal`, Escape, dan klik backdrop membatalkan perubahan sementara.
- Pada desktop, date picker tetap memakai perilaku `Terapkan` yang langsung menjalankan filter.

## Keputusan

Inbox bersifat per pengguna dan memuat pekerjaan aktif yang ditugaskan serta record historis yang memiliki keputusan oleh pengguna. Permission dan scope perusahaan menjadi batas akses; assignment aktif atau event keputusan menentukan record yang dapat dibuka. Role HR/Finance yang mempunyai akses ringkasan perusahaan tetap memakai halaman ringkasan masing-masing.
