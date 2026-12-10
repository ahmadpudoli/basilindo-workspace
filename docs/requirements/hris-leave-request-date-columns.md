# Penghapusan kolom rentang tanggal legacy pengajuan cuti

## Tujuan

Menghapus `hris_leave_requests.start_date` dan `hris_leave_requests.end_date` yang telah digantikan oleh daftar tanggal kanonik di `hris_leave_request_dates`.

## Acceptance criteria

- Alur HRIS aktif menyimpan, membaca, memvalidasi, dan menyortir tanggal melalui `hris_leave_request_dates.leave_date`.
- Migration menghapus indeks gabungan yang benar-benar ada pada kolom `employee_id/start_date/end_date` sebelum menghapus kolom; migration tidak bergantung pada nama index/prefix tetap.
- Migration berhenti dengan pesan yang jelas tanpa menghapus kolom bila masih ada nilai non-null di `start_date` atau `end_date`, agar data server dapat direkonsiliasi terlebih dahulu.
- Migration `down()` membuat kembali kedua kolom sebagai nullable dan mengisi rentang min/max dari detail tanggal untuk kompatibilitas skema lama.
- Tidak ada perubahan pada data tanggal kanonik di tabel rincian.
- Setelah migration diterapkan, kedua kolom dan indeks lamanya tidak ada pada tabel pengajuan cuti.

## Asumsi dan batas rollback

- Database lokal yang diperiksa berisi data uji: 37 pengajuan, kedua kolom kosong, dan 33 baris tanggal detail tanpa orphan.
- Rollback menyusun rentang tanggal dari tanggal minimum dan maksimum. Untuk daftar tanggal tidak berurutan, representasi rentang lama tidak dapat menyimpan celah tanggal; tabel detail tetap menjadi sumber data kanonik.
