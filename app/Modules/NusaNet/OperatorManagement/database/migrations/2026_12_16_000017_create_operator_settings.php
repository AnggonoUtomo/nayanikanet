<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operator_settings', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('operator_id')->constrained('operators')->restrictOnDelete();
            $table->string('key', 100);
            $table->string('type', 32);
            $table->jsonb('value');
            $table->foreignUlid('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->unique(['operator_id', 'key']);
        });
        DB::statement("ALTER TABLE operator_settings ADD CONSTRAINT operator_settings_type_check CHECK (type IN ('string','integer','string_array','enum'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('operator_settings');
    }
};
