<?php

use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', fn (Blueprint $t) => $t->unique(['operator_id', 'customer_id', 'id'], 'subscriptions_operator_customer_id_unique'));
        Schema::create('invoice_sequences', function (Blueprint $t) {
            $t->ulid('operator_id');
            $t->date('period');
            $t->bigInteger('last_number')->default(0);
            $t->primary(['operator_id', 'period']);
            $t->foreign('operator_id')->references('id')->on('operators')->restrictOnDelete();
        });
        Schema::create('invoices', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('operator_id')->constrained('operators')->restrictOnDelete();
            $t->ulid('customer_id');
            $t->ulid('subscription_id');
            $t->date('period');
            $t->string('number', 80);
            $t->string('obligation_key', 100);
            $t->date('issue_at');
            $t->date('due_at');
            $t->date('grace_until');
            $t->string('timezone', 64);
            $t->bigInteger('total');
            $t->bigInteger('outstanding');
            $t->enum('status', array_keys(Invoice::STATUSES));
            $t->jsonb('snapshot');
            $t->timestampTz('published_at')->nullable();
            $t->text('void_reason')->nullable();
            $t->bigInteger('revision')->default(1);
            $t->timestamps();
            $t->foreign(['operator_id', 'customer_id', 'subscription_id'], 'invoices_subscription_fk')->references(['operator_id', 'customer_id', 'id'])->on('subscriptions')->restrictOnDelete();
            $t->unique(['operator_id', 'subscription_id', 'period']);
            $t->unique(['operator_id', 'number']);
            $t->unique(['operator_id', 'obligation_key']);
            $t->unique(['operator_id', 'id']);
            $t->index(['operator_id', 'status', 'period']);
        });
        Schema::create('invoice_items', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('invoice_id');
            $t->unsignedInteger('position');
            $t->string('description', 255);
            $t->bigInteger('amount');
            $t->unique(['invoice_id', 'position']);
            $t->foreign(['operator_id', 'invoice_id'])->references(['operator_id', 'id'])->on('invoices')->restrictOnDelete();
        });
        DB::statement('ALTER TABLE invoices ADD CONSTRAINT invoices_values_check CHECK (total BETWEEN 0 AND 999999999999 AND outstanding BETWEEN 0 AND total AND revision > 0 AND EXTRACT(DAY FROM period)=1 AND due_at>=issue_at AND grace_until>=due_at)');
        DB::statement('ALTER TABLE invoice_items ADD CONSTRAINT invoice_items_amount_check CHECK (amount BETWEEN 0 AND 999999999999)');
        DB::unprepared(<<<'SQL'
CREATE FUNCTION nusanet_invoice_guard() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF TG_OP='DELETE' THEN RAISE EXCEPTION 'Riwayat tagihan tidak boleh dihapus'; END IF;
 IF TG_TABLE_NAME='invoice_items' THEN RAISE EXCEPTION 'Rincian tagihan tidak boleh diubah'; END IF;
 IF (to_jsonb(NEW) - ARRAY['status','outstanding','revision','void_reason','published_at','updated_at']) IS DISTINCT FROM (to_jsonb(OLD) - ARRAY['status','outstanding','revision','void_reason','published_at','updated_at']) THEN RAISE EXCEPTION 'Salinan tagihan tidak boleh diubah'; END IF;
 RETURN NEW;
END;
$$;
CREATE TRIGGER invoices_guard BEFORE UPDATE OR DELETE ON invoices FOR EACH ROW EXECUTE FUNCTION nusanet_invoice_guard();
CREATE TRIGGER invoice_items_guard BEFORE UPDATE OR DELETE ON invoice_items FOR EACH ROW EXECUTE FUNCTION nusanet_invoice_guard();
SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('invoice_sequences');
        DB::statement('DROP FUNCTION IF EXISTS nusanet_invoice_guard()');
        Schema::table('subscriptions', fn (Blueprint $t) => $t->dropUnique('subscriptions_operator_customer_id_unique'));
    }
};
