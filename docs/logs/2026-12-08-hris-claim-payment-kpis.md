# KPI status pembayaran ringkasan reimbursement

## Perubahan

- Menambahkan KPI Menunggu pembayaran dan Dibayar pada ringkasan Reimbursement.
- KPI memuat jumlah klaim dan total nilai yang dikelompokkan per mata uang.
- Nilai Menunggu pembayaran memakai `amount`; nilai Dibayar memakai `paid_amount` untuk merefleksikan nilai transaksi aktual.
- KPI mengikuti filter ringkasan dan response partial AJAX; Cash Advance tetap memakai empat KPI yang ada.
- Pada layar lebar enam KPI disusun dalam satu baris; tablet memakai tiga kolom dan layar kecil dua kolom.
- Memperbarui requirement dan checklist.

## Verifikasi

- Meninjau jalur kalkulasi KPI dari query terfilter serta partial Blade yang dirender ulang melalui AJAX.
- Tidak menjalankan test suite atau build.

## Risiko tersisa

- Total lintas mata uang sengaja tidak dijumlahkan menjadi satu angka karena tidak ada kurs konversi pada data klaim.
