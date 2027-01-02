<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const DEFINITIONS = [
        'INVOICE' => [
            ['field_name' => 'invoice_number', 'type' => 'string', 'mandatory' => true],
            ['field_name' => 'supplier_name', 'type' => 'string', 'mandatory' => false],
            ['field_name' => 'due_date', 'type' => 'date', 'mandatory' => false],
            ['field_name' => 'amount', 'type' => 'numeric_decimal', 'mandatory' => false],
            ['field_name' => 'currency', 'type' => 'currency', 'mandatory' => true],
        ],
        'FAKTUR_PAJAK' => [
            ['field_name' => 'tax_invoice_number', 'type' => 'string', 'mandatory' => true],
            ['field_name' => 'tax_period', 'type' => 'string', 'mandatory' => false],
            ['field_name' => 'tax_amount', 'type' => 'numeric_decimal', 'mandatory' => false],
            ['field_name' => 'currency', 'type' => 'currency', 'mandatory' => true],
        ],
        'PURCHASE_ORDER' => [
            ['field_name' => 'supplier_name', 'type' => 'string', 'mandatory' => false],
            ['field_name' => 'expected_delivery_date', 'type' => 'date', 'mandatory' => false],
            ['field_name' => 'amount', 'type' => 'numeric_decimal', 'mandatory' => false],
            ['field_name' => 'currency', 'type' => 'currency', 'mandatory' => true],
        ],
        'SURAT_PENAWARAN' => [
            ['field_name' => 'valid_until', 'type' => 'date', 'mandatory' => false],
            ['field_name' => 'contact_name', 'type' => 'string', 'mandatory' => false],
            ['field_name' => 'amount', 'type' => 'numeric_decimal', 'mandatory' => false],
            ['field_name' => 'currency', 'type' => 'currency', 'mandatory' => true],
        ],
        'KONTRAK_PERJANJIAN' => [
            ['field_name' => 'contract_number', 'type' => 'string', 'mandatory' => true],
            ['field_name' => 'effective_date', 'type' => 'date', 'mandatory' => false],
            ['field_name' => 'end_date', 'type' => 'date', 'mandatory' => false],
            ['field_name' => 'amount', 'type' => 'numeric_decimal', 'mandatory' => false],
            ['field_name' => 'currency', 'type' => 'currency', 'mandatory' => true],
        ],
        'BERITA_ACARA_BAST' => [
            ['field_name' => 'handover_date', 'type' => 'date', 'mandatory' => false],
            ['field_name' => 'recipient_name', 'type' => 'string', 'mandatory' => false],
            ['field_name' => 'amount', 'type' => 'numeric_decimal', 'mandatory' => false],
            ['field_name' => 'currency', 'type' => 'currency', 'mandatory' => true],
        ],
        'SURAT_JALAN_DO' => [
            ['field_name' => 'delivery_reference', 'type' => 'string', 'mandatory' => false],
            ['field_name' => 'delivery_date', 'type' => 'date', 'mandatory' => false],
            ['field_name' => 'recipient_name', 'type' => 'string', 'mandatory' => false],
        ],
        'KWITANSI' => [
            ['field_name' => 'payer_name', 'type' => 'string', 'mandatory' => false],
            ['field_name' => 'payment_date', 'type' => 'date', 'mandatory' => false],
            ['field_name' => 'amount', 'type' => 'numeric_decimal', 'mandatory' => true],
            ['field_name' => 'currency', 'type' => 'currency', 'mandatory' => true],
        ],
        'BUKTI_PEMBAYARAN' => [
            ['field_name' => 'payment_date', 'type' => 'date', 'mandatory' => false],
            ['field_name' => 'payment_method', 'type' => 'string', 'mandatory' => false],
            ['field_name' => 'bank_name', 'type' => 'string', 'mandatory' => false],
            ['field_name' => 'amount', 'type' => 'numeric_decimal', 'mandatory' => false],
            ['field_name' => 'currency', 'type' => 'currency', 'mandatory' => true],
        ],
        'REKENING_KORAN' => [
            ['field_name' => 'statement_period_start', 'type' => 'date', 'mandatory' => false],
            ['field_name' => 'statement_period_end', 'type' => 'date', 'mandatory' => false],
            ['field_name' => 'opening_balance', 'type' => 'numeric_decimal', 'mandatory' => false],
            ['field_name' => 'ending_balance', 'type' => 'numeric_decimal', 'mandatory' => false],
            ['field_name' => 'currency', 'type' => 'currency', 'mandatory' => true],
        ],
        'LEGALITAS_PERUSAHAAN' => [
            ['field_name' => 'legal_document_number', 'type' => 'string', 'mandatory' => false],
            ['field_name' => 'issuer', 'type' => 'string', 'mandatory' => false],
            ['field_name' => 'issued_at', 'type' => 'date', 'mandatory' => false],
            ['field_name' => 'expires_at', 'type' => 'date', 'mandatory' => false],
        ],
        'DOKUMEN_PERPAJAKAN' => [
            ['field_name' => 'tax_period', 'type' => 'string', 'mandatory' => false],
            ['field_name' => 'tax_type', 'type' => 'string', 'mandatory' => false],
            ['field_name' => 'amount', 'type' => 'numeric_decimal', 'mandatory' => false],
            ['field_name' => 'currency', 'type' => 'currency', 'mandatory' => true],
        ],
        'DOKUMEN_KEPEGAWAIAN' => [
            ['field_name' => 'employee_name', 'type' => 'string', 'mandatory' => false],
            ['field_name' => 'effective_date', 'type' => 'date', 'mandatory' => false],
            ['field_name' => 'end_date', 'type' => 'date', 'mandatory' => false],
        ],
        'DOKUMEN_PROJECT' => [
            ['field_name' => 'project_reference', 'type' => 'string', 'mandatory' => false],
            ['field_name' => 'effective_date', 'type' => 'date', 'mandatory' => false],
        ],
        'LAINNYA' => [
            ['field_name' => 'document_subtype', 'type' => 'string', 'mandatory' => false],
        ],
    ];

    public function up(): void
    {
        $connection = DB::connection('documents');

        foreach (self::DEFINITIONS as $code => $fields) {
            $type = $connection->table('document_types')
                ->whereNull('company_id')
                ->where('code', $code)
                ->first(['id', 'required_fields']);

            if (! $type || ! $this->isEmpty($type->required_fields)) {
                continue;
            }

            $connection->table('document_types')->where('id', $type->id)->update([
                'required_fields' => json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Type metadata may be edited or referenced after provisioning; preserve it on rollback.
    }

    private function isEmpty(mixed $fields): bool
    {
        if ($fields === null || $fields === '') {
            return true;
        }

        if (is_string($fields)) {
            $fields = json_decode($fields, true);
        }

        return ! is_array($fields) || $fields === [];
    }
};
