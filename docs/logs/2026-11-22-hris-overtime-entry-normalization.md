# Log pekerjaan — normalisasi rincian lembur HRIS

## Perubahan

- Menjadikan `overtime_request_entries` satu-satunya sumber tanggal kerja dan jam realisasi lembur.
- Menghapus field tanggal/jam dari fillable dan cast header serta tidak lagi menyalin nilai entri pertama ke header saat simpan.
- Menambahkan migration untuk membuat rincian legacy bila pengajuan belum memiliki entri, kemudian menghapus `work_date`, `start_time`, dan `end_time` dari `overtime_requests` beserta index gabungannya.
- Menyediakan rollback yang menambahkan kembali kolom dan memproyeksikan entri pertama.
- Mengubah daftar, persetujuan, dan ringkasan lembur agar menyajikan rentang tanggal atau jumlah jadwal dari entri. Pengurutan tanggal daftar pribadi juga memakai subquery entri.

## Verifikasi

- Penelusuran statis penggunaan model, controller, dan Blade dilakukan untuk kolom terkait.
- Test dan migration tidak dijalankan pada sesi ini.

## Risiko dan batas

- Rollback hanya dapat memproyeksikan satu entri ke kolom tunggal lama; rincian tambahan tetap tersimpan sebagai entri.
- Migration harus dijalankan pada database HRIS yang memakai tabel `overtime_request_entries` dan kolom `day_type` yang dibuat migration sebelumnya.
