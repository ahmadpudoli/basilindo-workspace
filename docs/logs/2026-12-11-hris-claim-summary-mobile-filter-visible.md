# Filter Ringkasan Reimbursement pada mobile

- Requirement: panel filter pada Ringkasan Reimbursement/Cash Advance langsung terlihat pada layar mobile.
- Perubahan: filter ringkasan ditandai terbuka secara default saat enhancement panel mobile dibuat. Tombol tetap dapat menutup/membuka panel; daftar klaim non-ringkasan dan halaman lain tetap memakai perilaku standar.
- Verifikasi: MCP browser pada viewport mobile memeriksa panel, aria-expanded, dan kontrol filter; `node --check resources/js/app.js`, `git diff --check`, dan build Vite.
- Risiko tersisa: panel terbuka memakai ruang vertikal lebih besar pada mobile, sesuai permintaan agar filter langsung ditampilkan.
