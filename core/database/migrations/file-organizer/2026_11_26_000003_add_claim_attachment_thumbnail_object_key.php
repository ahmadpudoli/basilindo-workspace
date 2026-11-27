<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('hris')->hasColumn('claim_expense_attachments', 'thumbnail_object_key')) {
            Schema::connection('hris')->table('claim_expense_attachments', function (Blueprint $table): void {
                $table->string('thumbnail_object_key')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::connection('hris')->hasColumn('claim_expense_attachments', 'thumbnail_object_key')) {
            Schema::connection('hris')->table('claim_expense_attachments', function (Blueprint $table): void {
                $table->dropColumn('thumbnail_object_key');
            });
        }
    }
};
