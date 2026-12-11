# Requirement ringkasan cuti dan sakit HRIS

## Tujuan

Menyediakan ringkasan pengajuan cuti dan sakit dalam scope perusahaan yang mudah dicari dan ditinjau di desktop maupun perangkat mobile.

## Acceptance criteria

- Pencarian kata kunci server-side mencari nama karyawan, NIP/nomor karyawan, dan nomor pengajuan serta mempertahankan kata kunci melalui query string dan pagination.
- Pencarian dan perubahan filter hanya mengambil data setelah tombol Terapkan diklik; Reset mengembalikan filter ke nilai default dan memperbarui tabel melalui AJAX tanpa reload halaman.
- Pagination dan perubahan jumlah baris memperbarui tabel melalui AJAX; loading tampil pada kartu tabel sampai respons selesai, error ditampilkan di panel filter, dan state filter/page tetap di query string serta mendukung back/forward browser.
- KPI Ringkasan Cuti & Sakit diperbarui dalam respons yang sama dengan tabel berdasarkan filter yang diterapkan; kata kunci tetap hanya menyaring daftar sesuai definisi metrik saat ini.
- Tabel menampilkan nama/NIP, nomor pengajuan, jenis, tanggal pengajuan, jumlah hari, status, dan aksi.
- Ringkasan Cuti & Sakit menampilkan tanggal pengajuan efektif (pengiriman ulang terakhir, pengajuan awal, atau `created_at` sebagai fallback) di bawah nomor; tanggal cuti/sakit tetap ditampilkan pada kolom tersendiri.
- Status Disetujui menampilkan tanggal persetujuan HR (atau atasan bila tidak tersedia) di bawah badge, dan status Ditolak menampilkan tanggal event `reject` terbaru.
- Di daftar pribadi cuti/sakit, tanggal pengajuan efektif ditampilkan di bawah nomor: pengiriman ulang terakhir, pengajuan awal, atau `created_at` sebagai fallback. Tanggal cuti/sakit tetap berada di kolom terpisah.
- Status Disetujui menampilkan tanggal persetujuan HR (atau atasan bila tidak tersedia) di bawah badge; status Ditolak menampilkan tanggal event `reject` terbaru.
- Lebar kolom ditetapkan proporsional; tanggal dapat membungkus, status tetap terbaca, dan tabel dapat digulir horizontal pada layar kecil tanpa isi kolom saling menimpa.
- Daftar menyediakan pilihan tampilan Tabel/Kartu; default Tabel, pilihan tersimpan di browser, dan tetap aktif saat data diperbarui melalui AJAX. Kartu disusun ringkas dan responsif dengan label per kolom.
- Kolom Aksi hanya menampilkan tombol dropdown compact berikon tiga titik vertikal. Menu menyediakan detail dan pratinjau dokumen bila tersedia, menggunakan pola posisi viewport agar tidak terpotong tabel, dan mempertahankan authorization yang berlaku.
- Metrik Total pengajuan, Masih diproses, Pengajuan ditolak, dan Pengajuan disetujui disajikan dalam satu panel ringkasan modern berwarna dengan pemisah, bukan kartu terpisah; metrik dalam proses memakai warna warning/kuning, disetujui menampilkan jumlah pengajuan dan keterangan jumlah hari dengan warna hijau, sedangkan metrik ditolak memakai warna merah. Layout KPI mobile menggunakan dua kolom yang seimbang.
- KPI Ringkasan Cuti & Sakit memakai panel global `workspace-overtime-summary-panel` dan `workspace-overtime-summary-card`, termasuk latar, aksen lingkaran kanan, serta padding vertikal compact. Toggle collapsible memakai class global `.workspace-mobile-panel` sehingga border dan latarnya sama dengan panel Filter data.
- Pada mobile, panel KPI dapat dibuka/tutup dan dimulai dalam keadaan collapsed; pada desktop panel tampil tanpa toggle.
- Scope data ringkasan tetap dibatasi berdasarkan permission dan perusahaan yang dapat diakses pengguna.
- Filter jenis cuti dan status mendukung banyak pilihan melalui dropdown, menerapkan seluruh pilihan di server, serta mempertahankan pilihan melalui query string dan pagination. Filter tahun, kata kunci, dan jumlah baris tetap bekerja bersama.
- Dropdown riwayat approval menyediakan “Disetujui oleh saya” dan “Ditolak oleh saya”, berdasarkan event keputusan (`approve`/`reject`) oleh pengguna login pada tahap atasan atau HR; filter dapat dipakai bersama jenis, status, tahun, kata kunci, sorting, dan pagination.
- Panel KPI memakai style global `workspace-overtime-summary-panel`/`workspace-overtime-summary-card`, dengan padding vertikal compact dan aksen lingkaran di ujung kanan.
- Pada tampilan mobile, KPI menggunakan panel collapsible global dan dalam kondisi collapsed secara default.
- Detail cuti/sakit menempatkan dokumen pendukung di panel tanggal dan alasan, tepat setelah alasan pengajuan; pratinjau/unduh tetap mengikuti authorization yang berlaku.
- Panel tanggal detail menampilkan identitas pemohon, NIP/nomor karyawan, perusahaan, dan unit/jabatan seperti informasi pemohon pada detail approval.
- Pada desktop, panel tanggal menggunakan 7/12 lebar baris dan timeline approval 5/12; pada layar kecil kedua panel tetap menumpuk.
- Timeline approval detail cuti/sakit menggunakan panel collapsible yang terbuka secara default, dengan kontrol berlabel dan state aksesibel.
- Detail memakai ringkasan dan panel modern yang compact dengan hierarki visual yang konsisten pada desktop dan layar kecil; tanggal memakai kotak berlatar lembut, sementara alasan dan dokumen tetap disusun datar dengan divider halus.
- Tombol Ajukan cuti/sakit pada daftar menggunakan ikon tambah, warna aksen lembut, serta state hover dan focus yang jelas tanpa mengubah tujuan atau pemeriksaan permission.

## Keputusan

Pencarian memakai PostgreSQL `ILIKE` untuk nama, nomor karyawan, dan nomor pengajuan. Panel metrik tetap mengikuti definisi agregasi yang sudah ada; kata kunci menyaring baris daftar.
