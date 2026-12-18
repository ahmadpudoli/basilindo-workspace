# Cetak dokumen pengajuan Cuti & Sakit

Status: diimplementasikan.

## Acceptance criteria

- Daftar Pengajuan Saya, Ringkasan Cuti & Sakit, dan halaman detail pengajuan menyediakan aksi **Cetak dokumen** hanya untuk pengajuan berstatus `approved`.
- Halaman cetak mengikuti representasi dokumen reimbursement: identitas perusahaan dan garis kepala dokumen, judul/nomor, panel ringkasan dua kolom, tabel rincian tanggal, dan kartu tanda tangan pemohon/Atasan/HR. Toolbar menyediakan pilihan ukuran kertas dan tombol cetak yang aktif setelah lampiran siap.
- Endpoint cetak hanya mengizinkan pemohon/pemilik pengajuan atau pengguna dengan permission `print_hris_leave` dalam scope perusahaan; super admin diizinkan. Pengajuan yang belum disetujui ditolak.
- Setiap akses cetak dicatat sebagai `hris.leave_request.printed` dengan metadata non-rahasia.
- Cetak dilakukan dari halaman pratinjau melalui dialog print browser. Lampiran pendukung PDF/JPEG/PNG ditampilkan sebagai halaman lanjutan dan ikut dicetak; file dengan format yang tidak didukung tidak dibuka sebagai konten inline.
- Pada tabel rincian tanggal, kolom Keterangan memuat nama hari libur dan konfirmasi tugas pemohon jika tersimpan; informasi ini menyatu dengan baris tanggal terkait.
- Kop cetakan menampilkan logo perusahaan tersimpan di samping nama melalui endpoint logo privat yang memeriksa Company policy; jika logo belum tersedia, nama perusahaan tetap ditampilkan.
- Tata letak cetak memakai jarak dan padding compact pada kop, ringkasan, rincian tanggal, dan tanda tangan agar area halaman utama termanfaatkan maksimal tanpa menghilangkan informasi; lampiran tetap dimulai pada halaman terpisah.

## Batasan

Dokumen ini merupakan lembar pengajuan dan persetujuan, bukan surat cuti dengan nomor surat terpisah. Isi alasan dan lampiran dapat memuat data pribadi sehingga akses mengikuti scope/policy cetak. Endpoint lampiran untuk preview cetak juga memeriksa policy `print`.
