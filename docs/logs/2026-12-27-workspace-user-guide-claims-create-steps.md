# Capture langkah Pengajuan Reimbursement

Tanggal: 2026-12-27

## Perubahan

- Langkah 2–6 dipetakan ke capture form aktual yang diambil saat sesi akun Jhon
  Doe: pilihan cakupan/keterangan, rincian biaya, bukti, total dan alur approval,
  serta tombol Kirim pengajuan.
- Langkah 7–9 dipetakan ke detail approval aktif tahap Atasan, Finance, dan
  Approver final. Panel berisi tombol Setujui, Tolak, dan Minta revisi diberi
  satu kotak merah; identitas pemohon, approver, NIP, perusahaan, dan nomor klaim
  disamarkan.
- Langkah 10 tidak lagi menampilkan capture.
- Cache capture diberi versi `20261227-claims-create-captures`.

## Data uji dan dampak

Pengajuan dummy reimbursement senilai IDR 2.500.000 dibuat dengan akun Jhon Doe
dan lampiran PNG uji. Untuk memperoleh capture tahap berurutan, dummy disetujui
oleh akun Atasan dan Finance. Status terakhir dibiarkan Menunggu approval final;
akun Approver final hanya membuka detail dan tidak mengirim keputusan.

## Verifikasi

- Halaman form dan ketiga detail tahap dibuka melalui MCP Playwright.
- Capture diperiksa secara visual: sasaran tiap langkah berada di dalam kotak
  merah, dan screenshot approval menampilkan tiga tombol keputusan sekaligus.
- Langkah 10 diverifikasi pada mapping sebagai `false`.
- Test suite tidak dijalankan.

## Catatan tersisa

Dummy reimbursement tetap berada di data uji pada status menunggu approval final.
