# Tabel detail payroll kembali memakai AJAX server-side

## Perubahan

- Pengecualian pemrosesan client-side pada kedua tabel detail payroll dibatalkan sesuai arahan pengguna.
- Controller kembali memfilter, mengurutkan, dan memaginasi pengajuan serta rincian tercatat di server.
- Pencarian, sorting, pagination, reset, dan perubahan jumlah baris kembali memuat HTML tabel melalui AJAX; state query string dan browser history dipertahankan.
- Metrik detail kembali menggunakan total paginator.
- Daftar periode payroll tidak berubah dan tetap memakai pemrosesan server-side melalui AJAX.
- Tabel rincian yang belum dan sudah dicatat dirapikan menjadi baris ringkasan per pengajuan dengan expandable detail berbentuk tabel.
- Checkbox pengajuan dipindahkan ke sisi tombol ikon detail dan diberi state visual custom; tiap rincian payroll tercatat tetap dapat dibatalkan sendiri.
- Baris pengajuan terpilih kini di-highlight, termasuk saat pilih semua, dengan warna yang disesuaikan untuk tema terang dan gelap.
- Pembatalan pencatatan dipindahkan ke baris ringkasan pengajuan; satu aksi membatalkan seluruh rincian pada periode itu dan mencatat satu event audit.
- Kolom total durasi di kedua daftar menampilkan jumlah keseluruhan beserta subtotal durasi hari kerja dan hari libur.
- Menu aksi tabel global ditutup setelah memilih item tombol, termasuk tindakan Edit yang membuka dialog modal.
- Dialog edit periode memuat accordion yang menjelaskan acuan tanggal persetujuan final HR dan dampak perubahan rentang pada pengajuan eligible maupun pencatatan yang sudah ada.
- Isi accordion edit periode disusun sebagai daftar bernomor agar acuan, dampak perubahan, dan batasan pencatatan mudah dibaca.
- Dialog edit periode menyinkronkan tanggal terpilih dengan kontrol tanggal Workspace yang memisahkan input tampilan dan nilai tanggal native.
- Penyimpanan edit periode memakai AJAX, menampilkan pesan sukses atau gagal, dan memuat ulang tabel periode setelah sukses.
- Ringkasan detail periode dipadatkan dan ditambahkan pratinjau cetak A4 landscape berisi rekap total per karyawan serta rincian lembur tercatat, nama pencetak, dan waktu cetak.
- Pratinjau cetak kini mensyaratkan permission granular `print_hris_overtime` sekaligus akses payroll, menyembunyikan tombol bagi pengguna tanpa izin, dan finance_admin menerima izin tersebut melalui seeder.
- Menu aksi daftar periode menampilkan Cetak sesuai RBAC; Edit hanya tersedia saat periode terbuka. Service juga menolak update periode tertutup agar pembatasan tidak hanya bergantung pada UI.
- Daftar dan detail pengajuan lembur karyawan menampilkan status pencatatan payroll hanya setelah disetujui HR; penghitung memakai relasi seluruh rincian payroll dan menampilkan nama periode pencatatan.
- Tabel rincian payroll tercatat kini mendukung pilih semua/pilih beberapa per halaman, pembatalan massal atomik melalui AJAX dengan satu event audit, dan tetap menyediakan pembatalan satuan per pengajuan.
- Checkbox tabel tercatat dipindahkan ke sisi kanan dekat detail dan aksi; tombol pembatalan satuan diringkas menjadi ikon dengan label aksesibel. Highlight pilihan memakai kelas global `.workspace-selectable-row` di kedua tabel payroll.
- Highlight tabel tercatat diberi override merah muda (termasuk tema gelap), dan checkbox per baris dipindahkan setelah tombol pembatalan ke posisi paling kanan.
- Daftar tercatat difilter, diurutkan, dan dipaginasi per pengajuan; metrik jumlah/durasi tetap menghitung rincian payroll.

## Verifikasi

- Pemeriksaan sintaks PHP dan JavaScript serta meninjau alur filter/pagination AJAX, pembacaan query string, dan refresh kedua tabel setelah mutasi.
- `php -l app/Modules/HRIS/Application/Services/OvertimePayrollController.php` — berhasil.
- `php -l app/Modules/HRIS/Domain/Models/OvertimeRequest.php` — berhasil.
- `php artisan view:cache` — berhasil mengompilasi Blade.
- `php artisan route:list --name=workspace.hris.payroll.periods.requests.cancel` — route pembatalan per pengajuan terdaftar.
- `node --check resources/js/app.js` — berhasil.
- `git diff --check` — berhasil.

## Asumsi dan risiko

- Test suite dan interaksi browser belum dijalankan pada sesi ini.
