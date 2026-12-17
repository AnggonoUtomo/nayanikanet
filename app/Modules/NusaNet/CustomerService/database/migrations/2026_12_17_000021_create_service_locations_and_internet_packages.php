<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_locations', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('operator_id')->constrained('operators')->restrictOnDelete();
            $table->ulid('customer_id');
            $table->text('address');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('revision')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->foreign(['operator_id', 'customer_id'])->references(['operator_id', 'id'])->on('customers')->restrictOnDelete();
            $table->unique(['operator_id', 'id']);
            $table->index(['operator_id', 'customer_id']);
        });
        Schema::create('internet_packages', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('operator_id')->constrained('operators')->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 120);
            $table->string('speed_label', 80);
            $table->bigInteger('monthly_price');
            $table->boolean('active')->default(true);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('revision')->default(1);
            $table->timestamps();
            $table->unique(['operator_id', 'code']);
            $table->unique(['operator_id', 'id']);
            $table->index(['operator_id', 'active', 'name']);
        });
        DB::statement('ALTER TABLE internet_packages ADD CONSTRAINT internet_packages_price_range CHECK (monthly_price BETWEEN 0 AND 999999999999)');
    }

    public function down(): void
    {
        Schema::dropIfExists('internet_packages');
        Schema::dropIfExists('service_locations');
    }
};
