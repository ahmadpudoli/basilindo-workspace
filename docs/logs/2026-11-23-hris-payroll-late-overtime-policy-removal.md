# Penghapusan kebijakan lembur terlambat pada periode payroll

- Menambahkan migration incremental untuk menghapus `payroll_periods.late_overtime_policy` pada koneksi HRIS; rollback mengembalikan kolom dengan default historis `carry_forward`.
- Membersihkan kolom Kebijakan, selector tambah/edit, pengisian form edit, dan validasi client-side yang masih tertinggal.
- Memperbarui requirement, keputusan, dan checklist payroll: `hr_approved_at` menjadi satu-satunya acuan eligibility.
- Verifikasi: pencarian referensi runtime serta pemeriksaan diff migration/view/dokumentasi. Test suite dan migration tidak dijalankan.
- Risiko tersisa: perubahan schema perlu diterapkan melalui migration pada environment tujuan. Data lama di kolom yang dihapus tidak lagi dipertahankan karena kebijakan bisnis tersebut sudah dinyatakan tidak digunakan.
