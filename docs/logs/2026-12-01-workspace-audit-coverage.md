# 2026-12-01 — Cakupan audit aktivitas Workspace

## Perubahan

- Menambahkan fallback audit pada middleware web untuk request mutasi berhasil
  yang belum mencatat event model/domain; metadata hanya menyimpan route,
  parameter route, actor, dan status respons tanpa body request.
- Memperluas cakupan observer untuk model bisnis HRIS, bundle/verifikasi,
  integrasi, saved search, dan subscription notifikasi.
- Menambahkan snapshot role beserta permission, relasi role/company/employee
  pada audit user, serta audit nomor rekening dengan nilai rekening disamarkan.
- Menambahkan pencatatan untuk retry queue/email, mapping dan sinkronisasi
  integrasi, relasi anggota/assignee project, preferensi notifikasi, push
  subscription, ekspor ticket, akses rekening, cetak payroll, dan akses file
  sensitif HRIS.
- Memusatkan sanitasi rekursif old/new values dan metadata; logger sekarang gagal
  jelas bila tabel `core.audit_logs` belum tersedia.
- Menghapus event eksplisit yang menduplikasi observer pada generation bundle
  dan review verification; perubahan relasi tetap memiliki event tersendiri.

## Verifikasi

- Meninjau seluruh route mutasi pada `workspace/routes/web.php`, observer model,
  serta pemanggilan audit eksplisit pada service/controller.
- `git diff --check` berhasil; `php -l` berhasil pada seluruh file PHP yang
  diubah.
- Feature test middleware fallback lulus (1 test, 8 assertions); unit test
  sanitasi lulus (1 test, 1 assertion).
- Pest menampilkan warning permission saat menulis cache hasil test di
  `workspace/vendor/pestphp/pest/.temp/test-results`; test tetap lulus.

## Risiko tersisa

- Bulk SQL dalam job integrasi tidak menghasilkan snapshot per baris; run
  integrasi mencatat status/count ringkas dan perubahan model Eloquent tetap
  dicatat observer.
- Operasi payroll memiliki tabel event khusus HRIS selain audit global; validasi
  rekonsiliasi kedua jejak dan test akses belum dijalankan.
