<?php

namespace Tests\Feature;

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class LifecycleExampleConcurrencyTest extends TestCase
{
    public function test_two_processes_create_one_story_and_one_completion_record(): void
    {
        $this->assertSame('nayanikanet_testing', DB::selectOne('SELECT current_database() AS name')->name);
        $this->assertFalse(Operator::where('code', 'LATIHAN-NUSANET')->exists(), 'Target fixture harus kosong; data yang sudah ada tidak dihapus.');
        $operator = Operator::factory()->create(['code' => 'LATIHAN-NUSANET', 'name' => 'Fixture proses bersamaan', 'status' => 'ACTIVE']);
        $owner = User::factory()->create(['is_active' => true, 'email_verified_at' => now()]);
        OperatorMembership::create(['operator_id' => $operator->id, 'user_id' => $owner->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $workers = [];
        try {
            DB::beginTransaction();
            DB::table('operators')->where('id', $operator->id)->lockForUpdate()->first();
            foreach ([1, 2] as $number) {
                $process = new Process([PHP_BINARY, base_path('tests/Support/LifecycleExampleWorker.php')], base_path(), [
                    'APP_ENV' => 'testing', 'DB_DATABASE' => 'nayanikanet_testing', 'DB_URL' => '', 'CACHE_STORE' => 'array',
                    'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync', 'MAIL_MAILER' => 'array',
                ]);
                $process->setInput(json_encode(['operator_id' => $operator->id], JSON_THROW_ON_ERROR));
                $process->setTimeout(30);
                $process->start();
                $workers[] = $process;
            }
            foreach ($workers as $process) {
                $this->assertTrue($process->waitUntil(fn () => str_contains($process->getOutput(), 'READY')), 'Proses uji harus siap sebelum kunci dilepas.');
            }
            DB::commit();
            $results = [];
            foreach ($workers as $process) {
                $process->wait();
                $this->assertTrue($process->isSuccessful(), $process->getOutput().$process->getErrorOutput());
                $lines = explode("\n", trim($process->getOutput()));
                $results[] = json_decode(end($lines), true, flags: JSON_THROW_ON_ERROR);
            }
            $reused = array_column($results, 'reused');
            sort($reused);
            $this->assertSame([false, true], $reused);
            $this->assertSame($results[0]['customer_id'], $results[1]['customer_id']);
            foreach (['customers' => 1, 'service_locations' => 1, 'internet_packages' => 1, 'subscriptions' => 1, 'invoices' => 1, 'invoice_items' => 1, 'payments' => 2] as $table => $count) {
                $this->assertSame($count, DB::table($table)->where('operator_id', $operator->id)->count());
            }
            $this->assertSame(150000, (int) DB::table('payments')->where('operator_id', $operator->id)->sum('amount'));
            $this->assertSame(1, DB::table('invoice_sequences')->where('operator_id', $operator->id)->value('last_number'));
            $this->assertSame(2, DB::table('receipt_sequences')->where('operator_id', $operator->id)->value('last_number'));
            $this->assertSame(1, DB::table('audit_logs')->where('event', 'training.lifecycle.completed')->whereRaw("context::jsonb ->> 'operator_id' = ?", [$operator->id])->count());
        } finally {
            if (DB::transactionLevel()) {
                DB::rollBack();
            }
            foreach ($workers as $process) {
                if ($process->isRunning()) {
                    $process->stop();
                }
            }
            // Bersihkan hanya fixture yang dibuat tes ini, pada database testing yang telah diperiksa.
            DB::transaction(function () use ($operator, $owner): void {
                foreach (['payments' => 'payments_guard', 'invoice_items' => 'invoice_items_guard', 'invoices' => 'invoices_guard'] as $table => $trigger) {
                    DB::statement("ALTER TABLE $table DISABLE TRIGGER $trigger");
                    DB::table($table)->where('operator_id', $operator->id)->delete();
                    DB::statement("ALTER TABLE $table ENABLE TRIGGER $trigger");
                }
                foreach (['receipt_sequences', 'invoice_sequences', 'subscriptions', 'service_locations', 'internet_packages', 'customers', 'operator_memberships'] as $table) {
                    DB::table($table)->where('operator_id', $operator->id)->delete();
                }
                DB::table('audit_logs')->whereRaw("context::jsonb ->> 'operator_id' = ?", [$operator->id])->delete();
                DB::table('operators')->where('id', $operator->id)->delete();
                DB::table('users')->where('id', $owner->id)->delete();
            });
        }
    }
}
