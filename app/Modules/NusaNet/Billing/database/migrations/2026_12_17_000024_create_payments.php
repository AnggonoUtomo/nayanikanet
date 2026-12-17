<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', fn (Blueprint $t) => $t->unique(['operator_id', 'customer_id', 'id'], 'invoices_operator_customer_id_unique'));
        Schema::create('receipt_sequences', function (Blueprint $t) {
            $t->ulid('operator_id');
            $t->string('period', 7);
            $t->bigInteger('last_number')->default(0);
            $t->primary(['operator_id', 'period']);
            $t->foreign('operator_id')->references('id')->on('operators')->restrictOnDelete();
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('operator_id')->constrained('operators')->restrictOnDelete();
            $t->ulid('customer_id');
            $t->ulid('invoice_id');
            $t->string('receipt_number', 80);
            $t->enum('method', ['cash', 'bank_transfer']);
            $t->bigInteger('amount');
            $t->date('paid_at');
            $t->string('reference', 120)->nullable();
            $t->string('reference_key', 64)->nullable();
            $t->uuid('idempotency_key');
            $t->string('request_fingerprint', 64);
            $t->enum('status', ['CONFIRMED', 'VOIDED'])->default('CONFIRMED');
            $t->jsonb('receipt_snapshot');
            $t->foreignUlid('received_by')->constrained('users')->restrictOnDelete();
            $t->timestampTz('confirmed_at');
            $t->string('proof_path')->nullable();
            $t->string('proof_sha256', 64)->nullable();
            $t->string('proof_mime', 50)->nullable();
            $t->timestampTz('voided_at')->nullable();
            $t->foreignUlid('voided_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->text('void_reason')->nullable();
            $t->bigInteger('revision')->default(1);
            $t->timestamps();
            $t->foreign(['operator_id', 'customer_id', 'invoice_id'], 'payments_invoice_fk')->references(['operator_id', 'customer_id', 'id'])->on('invoices')->restrictOnDelete();
            $t->unique(['operator_id', 'id']);
            $t->unique(['operator_id', 'receipt_number']);
            $t->unique(['operator_id', 'idempotency_key']);
            $t->unique(['operator_id', 'reference_key']);
            $t->index(['operator_id', 'invoice_id', 'status']);
        });
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_values_check CHECK (amount BETWEEN 1 AND 999999999999 AND revision>0 AND ((status='CONFIRMED' AND voided_at IS NULL AND voided_by IS NULL AND void_reason IS NULL) OR (status='VOIDED' AND voided_at IS NOT NULL AND voided_by IS NOT NULL AND length(void_reason)>=5)))");
        DB::unprepared(<<<'SQL'
CREATE FUNCTION nusanet_payment_guard() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF TG_OP='DELETE' THEN RAISE EXCEPTION 'Riwayat pembayaran tidak boleh dihapus'; END IF;
 IF (to_jsonb(NEW) - ARRAY['status','voided_at','voided_by','void_reason','revision','updated_at']) IS DISTINCT FROM (to_jsonb(OLD) - ARRAY['status','voided_at','voided_by','void_reason','revision','updated_at']) THEN RAISE EXCEPTION 'Fakta pembayaran tidak boleh diubah'; END IF;
 IF OLD.status='VOIDED' AND to_jsonb(NEW) IS DISTINCT FROM to_jsonb(OLD) THEN RAISE EXCEPTION 'Pembayaran batal adalah keadaan akhir'; END IF;
 RETURN NEW;
END;
$$;
CREATE TRIGGER payments_guard BEFORE UPDATE OR DELETE ON payments FOR EACH ROW EXECUTE FUNCTION nusanet_payment_guard();
SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('receipt_sequences');
        DB::statement('DROP FUNCTION IF EXISTS nusanet_payment_guard()');
        Schema::table('invoices', fn (Blueprint $t) => $t->dropUnique('invoices_operator_customer_id_unique'));
    }
};
