# Status periode pada cetak payroll

## Perubahan

- Menambahkan status periode saat dicetak pada panel informasi dokumen payroll.
- Menampilkan status Terbuka dengan badge hijau dan Ditutup dengan badge amber, termasuk aturan warna untuk hasil cetak.
- Memperbarui requirement dan checklist fitur payroll.

## Verifikasi

- Ditinjau nilai status periode yang digunakan aplikasi (`open` dan `closed`) serta template cetak.
- Belum menjalankan verifikasi browser/cetak.

## Risiko tersisa

- Status yang dicetak merupakan snapshot pada saat halaman cetak dirender; perubahan status sesudahnya tidak mengubah salinan yang sudah dicetak atau disimpan sebagai PDF.
