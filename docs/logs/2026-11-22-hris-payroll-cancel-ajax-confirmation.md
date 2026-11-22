# Pembatalan payroll tetap AJAX setelah konfirmasi

## Perubahan

- Modal konfirmasi global sebelumnya mengirim form melalui `form.submit()`, yang melewati event handler AJAX untuk mutation.
- Form bertanda `data-workspace-ajax-mutation` kini dikirim ulang melalui `requestSubmit()` setelah konfirmasi. Handler tabel menerima submit tersebut dan mengirim request AJAX.
- Setelah sukses, event refresh bersama memuat ulang tabel belum dicatat dan tabel sudah dicatat; halaman tidak melakukan navigasi penuh.

## Verifikasi

- Meninjau urutan event submit modal konfirmasi, handler mutation payroll, dan event refresh kedua tabel.

## Risiko tersisa

- Interaksi browser belum dijalankan pada sesi ini.
