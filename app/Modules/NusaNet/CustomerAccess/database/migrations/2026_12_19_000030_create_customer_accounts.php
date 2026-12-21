<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_accounts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('operator_id');
            $table->ulid('customer_id');
            $table->string('password')->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedBigInteger('revision')->default(1);
            $table->timestampTz('password_changed_at')->nullable();
            $table->timestampsTz();
            $table->unique(['operator_id', 'customer_id']);
            $table->foreign(['operator_id', 'customer_id'])->references(['operator_id', 'id'])->on('customers')->restrictOnDelete();
        });
        DB::statement('ALTER TABLE customer_accounts ADD CONSTRAINT customer_accounts_state_check CHECK (revision > 0 AND (NOT is_active OR (password IS NOT NULL AND password_changed_at IS NOT NULL)))');
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_accounts');
    }
};
