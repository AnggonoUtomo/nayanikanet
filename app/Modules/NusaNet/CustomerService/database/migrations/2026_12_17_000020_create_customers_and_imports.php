<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('operator_id')->constrained('operators')->restrictOnDelete();
            $table->string('customer_number', 40);
            $table->string('name', 120);
            $table->string('phone', 30);
            $table->text('notes')->nullable();
            $table->enum('status', ['ACTIVE', 'ARCHIVED'])->default('ACTIVE');
            $table->unsignedBigInteger('revision')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['operator_id', 'customer_number']);
            $table->unique(['operator_id', 'id']);
            $table->index(['operator_id', 'status', 'name']);
        });
        Schema::create('customer_imports', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('operator_id')->constrained('operators')->restrictOnDelete();
            $table->foreignUlid('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('import_key', 64);
            $table->json('result');
            $table->timestamps();
            $table->unique(['operator_id', 'import_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_imports');
        Schema::dropIfExists('customers');
    }
};
