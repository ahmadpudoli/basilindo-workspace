# Penyegaran tampilan dialog audit payroll

## Perubahan

- Membuat header popup audit beraksen pastel dengan ikon dan hierarki judul yang lebih jelas.
- Mengubah daftar event menjadi timeline compact dengan penanda warna lembut per kategori, label actor, timestamp berbentuk pill, ringkasan, dan blok alasan.
- Membatasi tinggi dialog serta memindahkan scroll ke dalam body agar header tetap terlihat saat daftar panjang.
- Menambahkan penyesuaian responsif dan tema gelap.
- Menambahkan accordion native yang compact untuk melihat tanggal, nomor pengajuan, karyawan, jam, jenis hari, durasi, dan uraian pada event pencatatan atau pembatalan.
- Memuat rincian berdasarkan ID sumber yang sudah dicatat pada metadata event dalam satu query untuk mencegah N+1.
- Merapatkan badge jumlah item agar berada langsung di sisi label accordion; ikon expand tetap di ujung kanan.
- Memberi event “Periode ditutup” badge status dan aksen merah muda.
- Memperbarui requirement dan checklist.

## Verifikasi

- `git diff --check` berhasil.
- `php -l` untuk `OvertimePayrollService.php` berhasil.
- Vite dev server aktif (`public/hot` mengarah ke localhost:5173), sehingga perubahan source dapat dimuat melalui HMR setelah reload halaman.
- Build produksi mentransformasi 119 modul tetapi gagal menulis/menghapus file pada `public/build` karena `EPERM`; pemeriksaan visual browser belum dilakukan.

## Risiko tersisa

- Build produksi perlu dijalankan kembali ketika file di `public/build` tidak terkunci.
