<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operators', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('name', 200);
            $table->string('status', 32)->default('DRAFT');
            $table->string('timezone', 64)->default('Asia/Jakarta');
            $table->timestampTz('activated_at')->nullable();
            $table->timestampsTz();
        });
        DB::statement("ALTER TABLE operators ADD CONSTRAINT operators_status_check CHECK (status IN ('DRAFT','PENDING_ACTIVATION','ACTIVE','SUSPENDED','CLOSED'))");
        DB::statement("ALTER TABLE operators ADD CONSTRAINT operators_code_check CHECK (code ~ '^[A-Z0-9][A-Z0-9_-]{0,49}$')");
        DB::statement('ALTER TABLE operators ADD CONSTRAINT operators_name_check CHECK (length(btrim(name)) > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('operators');
    }
};
