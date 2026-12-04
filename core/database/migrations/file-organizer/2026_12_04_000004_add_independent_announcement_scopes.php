<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('core');

        if (! $schema->hasTable('announcements')) {
            return;
        }

        $schema->table('announcements', function (Blueprint $table) use ($schema): void {
            if (! $schema->hasColumn('announcements', 'user_scope')) {
                $table->string('user_scope', 20)->default('all');
            }
            if (! $schema->hasColumn('announcements', 'location_scope')) {
                $table->string('location_scope', 20)->default('dashboard');
            }
            if (! $schema->hasColumn('announcements', 'company_scope')) {
                $table->string('company_scope', 20)->default('all');
            }
        });

        $announcements = DB::connection('core')->table('announcements');
        $announcements->where('audience_type', 'role')->update(['user_scope' => 'roles']);
        $announcements->where('audience_type', 'module')->update(['location_scope' => 'modules']);
        $announcements->where('audience_type', 'company')->update(['company_scope' => 'companies']);
    }

    public function down(): void
    {
        // Keep independent scope values on rollback so no targeting configuration is lost.
    }
};
