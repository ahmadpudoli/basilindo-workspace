# Tata letak filter Ringkasan Reimbursement mobile

- Requirement: field filter pada mobile tidak boleh bertumpuk atau terpotong.
- Perubahan: override grid khusus mobile agar seluruh field ringkasan Reimbursement tersusun satu kolom penuh; aturan grid tablet/desktop tetap dipakai pada layar yang sesuai.
- Verifikasi: ukur posisi setiap field dengan MCP browser pada viewport 393px, `git diff --check`, dan build Vite.
- Risiko tersisa: panel filter lebih panjang secara vertikal pada mobile.
