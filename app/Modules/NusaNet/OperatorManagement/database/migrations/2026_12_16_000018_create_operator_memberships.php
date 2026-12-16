<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operator_memberships', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('operator_id')->constrained('operators')->restrictOnDelete();
            $table->foreignUlid('user_id')->constrained('users')->restrictOnDelete();
            $table->string('role_key', 32);
            $table->string('status', 32)->default('PENDING_ACTIVATION');
            $table->timestampsTz();
            $table->unique(['operator_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });
        DB::statement("ALTER TABLE operator_memberships ADD CONSTRAINT membership_role_check CHECK (role_key IN ('owner','admin','cashier','network-admin'))");
        DB::statement("ALTER TABLE operator_memberships ADD CONSTRAINT membership_status_check CHECK (status IN ('PENDING_ACTIVATION','ACTIVE','SUSPENDED'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('operator_memberships');
    }
};
