# Penarikan lembur payroll berdasarkan persetujuan final

- Mengubah eligibility payroll agar mengambil rincian yang status pengajuannya `approved` dan `hr_approved_at` berada dalam rentang tanggal periode.
- Menghapus pemilihan kebijakan lembur terlambat dari request, service, model mass assignment, dan form periode yang aktif. Kolom lama `late_overtime_policy` dibiarkan di database untuk menjaga data/migrasi lama; aplikasi tidak lagi membaca atau menulisnya.
- Menampilkan penjelasan acuan tanggal melalui accordion pada form pembuatan periode dan detail payroll; rentang periode sekarang dijelaskan sebagai rentang tanggal persetujuan final HR.
- Memperbarui requirement, keputusan, dan checklist payroll.
- Verifikasi: menelusuri pemanggil view agar perubahan diterapkan pada halaman aktif; memeriksa query eligibility, request validation, dan pemakaian policy. Test suite tidak dijalankan.
- Risiko tersisa: data pengajuan lama yang berstatus `approved` tetapi tidak memiliki `hr_approved_at` tidak akan ditarik otomatis. Tidak ada fallback ke `created_at` atau tanggal kerja karena dapat mengubah periode payroll secara keliru; perlu penanganan data bisnis bila rekaman semacam ini ada.
