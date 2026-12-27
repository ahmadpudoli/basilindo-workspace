# Log — Panduan Pengguna HRIS v8

## Perubahan

- Membuat DOCX baru `Panduan_Pengguna_HRIS_Basilindo_Workspace_v8.docx`.
- Mengambil capture halaman `/workspace/user-guide` menggunakan MCP pada viewport web desktop dan menambahkannya ke bab akses/panduan.
- Mengganti capture tabel yang sebelumnya berupa potongan baris dengan capture seluruh halaman antrean, payroll, dan daftar klaim.
- Menelusuri halaman reimbursement yang menampilkan 404. Penyebabnya adalah memakai URL `/workspace/hris/approvals/claim/{id}/final` untuk halaman detail klaim; route detail yang benar ialah `/workspace/hris/claims/{id}`. Capture final diganti dari halaman detail dan daftar klaim yang berhasil dimuat.
- Capture yang baru dibuat melalui MCP menampilkan halaman penuh dan tabel pada mode Tabel.

## Verifikasi

- DOCX berisi 47 gambar dan 47 relasi media; tidak ada gambar potongan tipis dengan tinggi di bawah 200 piksel.
- Keterangan gambar bernomor berurutan 1–47.
- Capture user guide, halaman detail klaim, daftar klaim, antrean persetujuan, dan payroll diperiksa dengan MCP; route yang diperiksa menampilkan halaman aplikasi yang dimaksud.
- Tidak ada teks 404 pada isi dokumen.
- Tidak menjalankan test aplikasi; verifikasi dilakukan terhadap halaman MCP dan paket DOCX.

## Batasan

- Capture cabang transaksi revisi dan penolakan per jenis pengajuan belum seluruhnya tersedia.
