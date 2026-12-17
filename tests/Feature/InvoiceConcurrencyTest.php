<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Support\BillingFixture;
use Tests\TestCase;

class InvoiceConcurrencyTest extends TestCase
{
    use BillingFixture;

    public function test_two_processes_create_one_obligation_number_item_and_audit(): void
    {
        $this->assertSame('nayanikanet_testing', DB::connection()->getDatabaseName());
        extract($this->billingFixture());
        $workers = [];
        try {
            DB::beginTransaction();
            DB::table('operators')->where('id', $op->id)->lockForUpdate()->first();
            foreach ([1, 2] as $n) {
                $p = new Process([PHP_BINARY, base_path('tests/Support/InvoiceWorker.php')], base_path(), ['APP_ENV' => 'testing', 'DB_DATABASE' => 'nayanikanet_testing', 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array']);
                $p->setInput(json_encode(['actor' => $actor->id, 'operator' => $op->id]));
                $p->setTimeout(30);
                $p->start();
                $workers[] = $p;
            }
            usleep(300000);
            DB::commit();
            $created = [];
            foreach ($workers as $p) {
                $p->wait();
                $this->assertTrue($p->isSuccessful(), $p->getOutput());
                $created[] = json_decode($p->getOutput(), true)['created'];
            }sort($created);
            $this->assertSame([0, 1], $created);
            $this->assertSame(1, DB::table('invoices')->where('operator_id', $op->id)->count());
            $this->assertSame(1, DB::table('invoice_items')->where('operator_id', $op->id)->count());
            $this->assertSame(1, DB::table('invoice_sequences')->where('operator_id', $op->id)->value('last_number'));
            $this->assertSame(1, DB::table('audit_logs')->where('event', 'invoice.published')->whereRaw("context::jsonb ->> 'operator_id' = ?", [$op->id])->count());
        } finally {
            if (DB::transactionLevel()) {
                DB::rollBack();
            }foreach ($workers as $p) {
                if ($p->isRunning()) {
                    $p->stop();
                }
            }
            // Hanya data pengujian sendiri; pelindung riwayat diaktifkan lagi dalam transaksi yang sama.
            DB::transaction(function () use ($op) {
                DB::statement('ALTER TABLE invoice_items DISABLE TRIGGER invoice_items_guard');
                DB::statement('ALTER TABLE invoices DISABLE TRIGGER invoices_guard');
                DB::table('invoice_items')->where('operator_id', $op->id)->delete();
                DB::table('invoices')->where('operator_id', $op->id)->delete();
                DB::statement('ALTER TABLE invoice_items ENABLE TRIGGER invoice_items_guard');
                DB::statement('ALTER TABLE invoices ENABLE TRIGGER invoices_guard');
                foreach (['invoice_sequences', 'subscriptions', 'service_locations', 'internet_packages', 'customers', 'operator_memberships'] as $table) {
                    DB::table($table)->where('operator_id', $op->id)->delete();
                }
                DB::table('audit_logs')->whereRaw("context::jsonb ->> 'operator_id' = ?", [$op->id])->delete();
                DB::table('operators')->where('id', $op->id)->delete();
            });
            $actor->forceDelete();
        }
    }
}
