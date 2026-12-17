<?php

namespace Tests\Feature;

use App\Modules\NusaNet\Billing\Application\Actions\ManageInvoices;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\Support\BillingFixture;
use Tests\TestCase;

class PaymentConcurrencyTest extends TestCase
{
    use BillingFixture;

    public function test_same_key_two_processes_make_one_payment_and_receipt(): void
    {
        $this->concurrent(true);
    }

    public function test_different_keys_two_processes_cannot_overpay(): void
    {
        $this->concurrent(false);
    }

    private function concurrent(bool $sameKey): void
    {
        $this->assertSame('nayanikanet_testing', DB::connection()->getDatabaseName());
        extract($this->billingFixture());
        app(ManageInvoices::class)->generate($actor, $ctx, ['period' => '2026-12', 'mode' => 'publish']);
        $invoice = Invoice::where('operator_id', $op->id)->firstOrFail();
        $workers = [];
        try {
            $key = (string) Str::uuid();
            DB::beginTransaction();
            DB::table('operators')->where('id', $op->id)->lockForUpdate()->first();
            foreach ([1, 2] as $n) {
                $p = new Process([PHP_BINARY, base_path('tests/Support/PaymentWorker.php')], base_path(), ['APP_ENV' => 'testing', 'DB_DATABASE' => 'nayanikanet_testing', 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array']);
                $p->setInput(json_encode(['actor' => $actor->id, 'operator' => $op->id, 'invoice' => $invoice->id, 'amount' => $sameKey ? 50000 : 100000, 'key' => $sameKey ? $key : (string) Str::uuid()]));
                $p->setTimeout(30);
                $p->start();
                $workers[] = $p;
            }
            usleep(300000);
            DB::commit();
            $results = [];
            foreach ($workers as $p) {
                $p->wait();
                $this->assertTrue($p->isSuccessful(), $p->getOutput());
                $results[] = json_decode($p->getOutput(), true);
            }
            if ($sameKey) {
                $this->assertSame($results[0]['id'], $results[1]['id']);
            } else {
                $this->assertCount(1, array_filter($results, fn ($r) => isset($r['error'])));
            }
            $this->assertSame(1, DB::table('payments')->where('operator_id', $op->id)->count());
            $this->assertSame(1, DB::table('receipt_sequences')->where('operator_id', $op->id)->value('last_number'));
            $this->assertSame($sameKey ? 100000 : 50000, $invoice->fresh()->outstanding);
            $this->assertSame(1, DB::table('audit_logs')->where('event', 'payment.confirmed')->whereRaw("context::jsonb ->> 'operator_id' = ?", [$op->id])->count());
        } finally {
            if (DB::transactionLevel()) {
                DB::rollBack();
            }foreach ($workers as $p) {
                if ($p->isRunning()) {
                    $p->stop();
                }
            }
            // Pembersihan hanya data fixture sendiri pada DB pengujian yang diperiksa di atas.
            DB::transaction(function () use ($op) {
                foreach (['payments' => 'payments_guard', 'invoice_items' => 'invoice_items_guard', 'invoices' => 'invoices_guard'] as $table => $trigger) {
                    DB::statement("ALTER TABLE $table DISABLE TRIGGER $trigger");
                    DB::table($table)->where('operator_id', $op->id)->delete();
                    DB::statement("ALTER TABLE $table ENABLE TRIGGER $trigger");
                }
                foreach (['receipt_sequences', 'invoice_sequences', 'subscriptions', 'service_locations', 'internet_packages', 'customers', 'operator_memberships'] as $table) {
                    DB::table($table)->where('operator_id', $op->id)->delete();
                }DB::table('audit_logs')->whereRaw("context::jsonb ->> 'operator_id' = ?", [$op->id])->delete();
                DB::table('operators')->where('id', $op->id)->delete();
            });
            $actor->forceDelete();
        }
    }
}
