<?php

namespace Tests\Feature;

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConnectionConcurrencyTest extends TestCase
{
    public function test_two_processes_same_key_create_one_profile_event_and_audit(): void
    {
        $this->assertSame('nayanikanet_testing', DB::connection()->selectOne('select current_database() as name')->name);
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        $actor = User::factory()->create();
        OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $actor->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $workers = [];
        try {
            $key = (string) Str::uuid();
            DB::beginTransaction();
            DB::table('operators')->where('id', $op->id)->lockForUpdate()->first();
            foreach ([1, 2] as $n) {
                $process = new Process([PHP_BINARY, base_path('tests/Support/ConnectionWorker.php')], base_path(), ['APP_ENV' => 'testing', 'DB_DATABASE' => 'nayanikanet_testing', 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array']);
                $process->setInput(json_encode(['actor' => $actor->id, 'operator' => $op->id, 'key' => $key]));
                $process->setTimeout(30);
                $process->start();
                $workers[] = $process;
            }
            usleep(300000);
            DB::commit();
            $ids = [];
            foreach ($workers as $process) {
                $process->wait();
                $this->assertTrue($process->isSuccessful(), $process->getOutput());
                $ids[] = json_decode($process->getOutput(), true)['id'];
            }
            $this->assertSame($ids[0], $ids[1]);
            $this->assertSame(1, DB::table('network_connections')->where('operator_id', $op->id)->count());
            $this->assertSame(1, DB::table('connection_events')->where('operator_id', $op->id)->count());
            $this->assertSame(1, DB::table('audit_logs')->where('subject_id', $ids[0])->count());
        } finally {
            if (DB::transactionLevel()) {
                DB::rollBack();
            }foreach ($workers as $process) {
                if ($process->isRunning()) {
                    $process->stop();
                }
            }
            // Hanya fixture milik pengujian ini; pelindung diaktifkan kembali dalam transaksi yang sama.
            DB::transaction(function () use ($op) {
                foreach (['connection_events' => 'connection_events_guard', 'network_connections' => 'network_connections_guard'] as $table => $trigger) {
                    DB::statement("ALTER TABLE $table DISABLE TRIGGER $trigger");
                    DB::table($table)->where('operator_id', $op->id)->delete();
                    DB::statement("ALTER TABLE $table ENABLE TRIGGER $trigger");
                }DB::table('audit_logs')->whereRaw("context::jsonb ->> 'operator_id' = ?", [$op->id])->delete();
                DB::table('operator_memberships')->where('operator_id', $op->id)->delete();
                DB::table('operators')->where('id', $op->id)->delete();
            });
            $actor->forceDelete();
        }
    }
}
