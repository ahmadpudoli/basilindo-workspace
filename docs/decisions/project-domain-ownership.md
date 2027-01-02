# Keputusan: kepemilikan domain Project

- **Status:** Accepted — 2026-12-30.
- **Keputusan:** Domain Project dimiliki modul Project Management. Tabel kanonis target adalah `pm_projects`, `pm_project_parties`, dan `pm_project_members`.
- **Boundary Core:** Core tetap memiliki platform umum dan adapter integrasi Odoo. Adapter tidak memiliki aturan domain Project dan harus meminta Project Management membuat atau memperbarui record melalui application service.
- **Boundary konsumen:** CRM, Document Management, dan HRIS menyimpan/menggunakan referensi Project melalui kontrak publik Project Management. Modul-modul itu tidak memiliki salinan tabel Project.
- **Alasan:** Project dibuat, dikelola, dan diberi akses melalui Project Management. Prefix `core_` saat ini berasal dari koneksi Core lama, bukan ownership yang diinginkan. Sinkronisasi Odoo merupakan sumber data eksternal, bukan alasan untuk menjadikan Core pemilik domain.
- **Konsekuensi:** Tabel `core_projects`, `core_project_parties`, dan `core_project_members` dipertahankan selama migrasi. Migrasi harus memindahkan pemakaian model, query, dan relasi secara bertahap, menjaga ID, nomor project, party, member, dan seluruh referensi lintas modul. Tabel lama tidak boleh dihapus sebelum cutover tervalidasi dan periode kompatibilitas selesai.
- **Foreign key:** Relasi internal PM mengarah ke tabel `pm_`. Referensi dari prefix lain tetap memakai validasi service sampai tersedia rancangan FK lintas koneksi yang aman.
- **Alternatif ditolak:** Menyimpan dua salinan Project, atau hanya mengganti prefix tabel tanpa memindahkan ownership code dan write path.
- **Supersedes:** Bagian ownership Project pada keputusan “Database terpusat dan prefix tabel” tanggal 2026-10-02. Keputusan lama tetap berlaku untuk Company/User dan aturan koneksi/prefix lain.
- **Supersedes:** Bagian ownership Project pada keputusan “Database terpusat dan prefix tabel” tanggal 2026-10-02. Keputusan lama tetap berlaku untuk Company/User dan aturan koneksi/prefix lain.
