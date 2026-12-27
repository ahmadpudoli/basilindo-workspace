<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('core')->hasColumn('users', 'deleted_at')) {
            return;
        }

        Schema::connection('core')->table('users', function (Blueprint $table): void {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        if (! Schema::connection('core')->hasColumn('users', 'deleted_at')) {
            return;
        }

        Schema::connection('core')->table('users', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};
