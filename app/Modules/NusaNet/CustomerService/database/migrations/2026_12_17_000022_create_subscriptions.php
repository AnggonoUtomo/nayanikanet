<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_locations', fn (Blueprint $table) => $table->unique(['operator_id', 'customer_id', 'id'], 'service_locations_operator_customer_id_unique'));
        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('operator_id')->constrained('operators')->restrictOnDelete();
            $table->ulid('customer_id');
            $table->ulid('location_id');
            $table->ulid('package_id');
            $table->enum('status', ['PENDING', 'ACTIVE', 'SUSPENDED', 'TERMINATED'])->default('PENDING');
            $table->date('billing_start_at');
            $table->string('package_code', 40);
            $table->string('package_name', 120);
            $table->string('speed_label', 80);
            $table->bigInteger('monthly_price');
            $table->uuid('request_key');
            $table->text('status_reason')->nullable();
            $table->unsignedBigInteger('revision')->default(1);
            $table->timestamps();
            $table->foreign(['operator_id', 'customer_id'])->references(['operator_id', 'id'])->on('customers')->restrictOnDelete();
            $table->foreign(['operator_id', 'customer_id', 'location_id'], 'subscriptions_customer_location_fk')->references(['operator_id', 'customer_id', 'id'])->on('service_locations')->restrictOnDelete();
            $table->foreign(['operator_id', 'package_id'])->references(['operator_id', 'id'])->on('internet_packages')->restrictOnDelete();
            $table->unique(['operator_id', 'id']);
            $table->unique(['operator_id', 'request_key']);
            $table->index(['operator_id', 'status', 'billing_start_at']);
            $table->index(['operator_id', 'customer_id']);
            $table->index(['operator_id', 'package_id']);
            $table->index(['operator_id', 'location_id']);
        });
        DB::statement('ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_price_range CHECK (monthly_price BETWEEN 0 AND 999999999999)');
        DB::statement('ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_month_start CHECK (EXTRACT(DAY FROM billing_start_at) = 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::table('service_locations', fn (Blueprint $table) => $table->dropUnique('service_locations_operator_customer_id_unique'));
    }
};
