<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('web_push_subscriptions', function (Blueprint $table): void {
            $table->string('session_id', 255)->nullable();
            $table->index(['user_id', 'session_id'], 'web_push_subscriptions_user_session_index');
        });
    }

    public function down(): void
    {
        Schema::table('web_push_subscriptions', function (Blueprint $table): void {
            $table->dropIndex('web_push_subscriptions_user_session_index');
            $table->dropColumn('session_id');
        });
    }
};
