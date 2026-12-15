<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('hris');
        if (! $schema->hasTable('employees')) return;

        $columns = [
            'emergency_contact_name' => fn (Blueprint $table) => $table->string('emergency_contact_name', 150)->nullable(),
            'emergency_contact_phone' => fn (Blueprint $table) => $table->string('emergency_contact_phone', 30)->nullable(),
            'emergency_contact_relationship' => fn (Blueprint $table) => $table->string('emergency_contact_relationship', 80)->nullable(),
            'address_line' => fn (Blueprint $table) => $table->text('address_line')->nullable(),
            'province_code' => fn (Blueprint $table) => $table->string('province_code', 20)->nullable()->index(),
            'city_code' => fn (Blueprint $table) => $table->string('city_code', 20)->nullable()->index(),
            'district_code' => fn (Blueprint $table) => $table->string('district_code', 20)->nullable()->index(),
            'village_code' => fn (Blueprint $table) => $table->string('village_code', 20)->nullable()->index(),
            'postal_code' => fn (Blueprint $table) => $table->string('postal_code', 12)->nullable(),
        ];

        foreach ($columns as $column => $definition) {
            if ($schema->hasColumn('employees', $column)) continue;
            $schema->table('employees', $definition);
        }
    }

    public function down(): void
    {
        // Keep personal data and references when rolling application code back.
    }
};
