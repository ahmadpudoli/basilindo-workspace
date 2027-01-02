<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection('documents');
        $existingCodes = $connection->table('document_types')->whereNull('company_id')->pluck('code')->all();
        $now = now();
        $types = [
            ['code' => 'INVOICE', 'name' => 'Invoice'],
            ['code' => 'FAKTUR_PAJAK', 'name' => 'Faktur Pajak'],
            ['code' => 'PURCHASE_ORDER', 'name' => 'Purchase Order (PO)'],
            ['code' => 'SURAT_PENAWARAN', 'name' => 'Surat Penawaran'],
            ['code' => 'KONTRAK_PERJANJIAN', 'name' => 'Kontrak / Perjanjian'],
            ['code' => 'BERITA_ACARA_BAST', 'name' => 'Berita Acara / BAST'],
            ['code' => 'SURAT_JALAN_DO', 'name' => 'Surat Jalan / Delivery Order'],
            ['code' => 'KWITANSI', 'name' => 'Kwitansi'],
            ['code' => 'BUKTI_PEMBAYARAN', 'name' => 'Bukti Pembayaran'],
            ['code' => 'REKENING_KORAN', 'name' => 'Rekening Koran'],
            ['code' => 'LEGALITAS_PERUSAHAAN', 'name' => 'Dokumen Legalitas Perusahaan'],
            ['code' => 'DOKUMEN_PERPAJAKAN', 'name' => 'Dokumen Perpajakan'],
            ['code' => 'DOKUMEN_KEPEGAWAIAN', 'name' => 'Dokumen Kepegawaian'],
            ['code' => 'DOKUMEN_PROJECT', 'name' => 'Dokumen Project'],
            ['code' => 'LAINNYA', 'name' => 'Lainnya'],
        ];

        foreach ($types as $type) {
            if (in_array($type['code'], $existingCodes, true)) {
                continue;
            }

            $connection->table('document_types')->insert([
                'company_id' => null,
                'name' => $type['name'],
                'code' => $type['code'],
                'required_fields' => null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $existingCodes[] = $type['code'];
        }
    }

    public function down(): void
    {
        // Preserve master data: an administrator may have edited or used these types after provisioning.
    }
};
