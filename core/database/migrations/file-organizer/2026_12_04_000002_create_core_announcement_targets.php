<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('core')->hasTable('announcement_targets')) {
            Schema::connection('core')->create('announcement_targets', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
                $table->string('audience_type', 20);
                $table->string('audience_value', 120);
                $table->timestampsTz();
                $table->unique(['announcement_id', 'audience_type', 'audience_value'], 'announcement_targets_unique');
                $table->index(['audience_type', 'audience_value'], 'announcement_targets_lookup');
            });
        }

        $now = now();
        DB::connection('core')->table('announcements')
            ->whereIn('audience_type', ['company', 'role', 'module'])
            ->whereNotNull('audience_value')
            ->orderBy('id')
            ->chunkById(500, function ($announcements) use ($now): void {
                $targets = $announcements->map(fn ($announcement): array => [
                    'announcement_id' => $announcement->id,
                    'audience_type' => $announcement->audience_type,
                    'audience_value' => $announcement->audience_value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                if ($targets !== []) {
                    DB::connection('core')->table('announcement_targets')->insertOrIgnore($targets);
                }
            });
    }

    public function down(): void
    {
        // Preserve audience target data so rollback never drops targeting records.
    }
};
