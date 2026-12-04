<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('core')->hasTable('announcements')) {
            Schema::connection('core')->create('announcements', function (Blueprint $table): void {
                $table->id();
                $table->string('title', 180);
                $table->text('body');
                $table->string('audience_type', 20)->default('all')->index();
                $table->string('audience_value', 120)->nullable()->index();
                $table->string('priority', 20)->default('normal')->index();
                $table->string('status', 20)->default('draft')->index();
                $table->string('action_label', 80)->nullable();
                $table->string('action_url', 2048)->nullable();
                $table->timestampTz('starts_at')->index();
                $table->timestampTz('ends_at')->nullable()->index();
                $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestampsTz();
                $table->index(['status', 'starts_at', 'ends_at']);
            });
        }

        if (! Schema::connection('core')->hasTable('announcement_user_states')) {
            Schema::connection('core')->create('announcement_user_states', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestampTz('read_at')->nullable();
                $table->timestampTz('dismissed_at')->nullable();
                $table->timestampsTz();
                $table->unique(['announcement_id', 'user_id']);
                $table->index(['user_id', 'dismissed_at']);
            });
        }
    }

    public function down(): void
    {
        // Preserve published announcements and their read-state data on rollback.
    }
};
