<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('hris')->create('claim_expense_attachments', function (Blueprint $table): void {
            $table->string('id', 26)->primary();
            $table->string('claim_expense_item_id', 26)->index();
            $table->string('object_key')->index();
            $table->string('original_name')->nullable();
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->unsignedSmallInteger('position')->default(1);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->foreign('claim_expense_item_id', 'hris_claim_expense_attachments_item_fk')
                ->references('id')->on('claim_expense_items')->cascadeOnDelete();
            $table->index(['claim_expense_item_id', 'is_active', 'position'], 'hris_claim_expense_attachments_order_idx');
        });

        $connection = DB::connection('hris');
        $connection->table('claim_expense_items')->whereNotNull('attachment_object_key')
            ->orderBy('id')->chunkById(100, function ($items) use ($connection): void {
                foreach ($items as $item) {
                    $connection->table('claim_expense_attachments')->insert([
                        'id' => (string) \Illuminate\Support\Str::ulid(),
                        'claim_expense_item_id' => $item->id,
                        'object_key' => $item->attachment_object_key,
                        'original_name' => null,
                        'position' => 1,
                        'is_active' => true,
                        'created_at' => $item->created_at,
                        'updated_at' => $item->updated_at,
                    ]);
                }
            }, 'id');
    }

    public function down(): void
    {
        $attachmentRows = DB::connection('hris')->table('claim_expense_attachments')->count();
        $legacyRows = DB::connection('hris')->table('claim_expense_items')->whereNotNull('attachment_object_key')->count();
        if ($attachmentRows > $legacyRows) {
            throw new RuntimeException('Rollback dibatalkan karena tabel sudah menyimpan bukti tambahan yang tidak dapat direpresentasikan oleh kolom bukti lama.');
        }

        Schema::connection('hris')->dropIfExists('claim_expense_attachments');
    }
};
