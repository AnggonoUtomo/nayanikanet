<?php

namespace Tests\Feature;

use App\Modules\NusaNet\CustomerService\Application\Queries\CustomerCsv;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\CustomerImport;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class CustomerImportConcurrencyTest extends TestCase
{
    public function test_two_processes_commit_one_import_and_return_the_same_result(): void
    {
        $this->assertSame('nayanikanet_testing', DB::connection()->getDatabaseName());
        $operator = Operator::factory()->create(['status' => 'ACTIVE']);
        $actor = User::factory()->create();
        OperatorMembership::create(['operator_id' => $operator->id, 'user_id' => $actor->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $workers = [];
        try {
            $ctx = app(ResolveOperatorContext::class)->resolve($actor, $operator->id);
            $preview = app(CustomerCsv::class)->preview($actor, $ctx, "number,name,phone,notes,status,package_code\nPAR-001,Contoh Bersamaan,081234567890,,ACTIVE,\n");
            foreach ([1, 2] as $index) {
                $process = new Process([PHP_BINARY, base_path('tests/Support/CustomerImportWorker.php')], base_path(), ['APP_ENV' => 'testing', 'DB_DATABASE' => 'nayanikanet_testing', 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array']);
                $process->setInput(json_encode(['actor' => $actor->id, 'operator' => $operator->id, 'token' => $preview['token']], JSON_THROW_ON_ERROR));
                $process->setTimeout(30);
                $process->start();
                $workers[] = $process;
            }
            foreach ($workers as $worker) {
                $worker->wait();
                $this->assertTrue($worker->isSuccessful(), $worker->getOutput());
            }
            $this->assertSame(json_decode($workers[0]->getOutput(), true), json_decode($workers[1]->getOutput(), true));
            $this->assertSame(1, Customer::where('operator_id', $operator->id)->count());
            $this->assertSame(1, CustomerImport::where('operator_id', $operator->id)->count());
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
            DB::table('audit_logs')->whereRaw("context::jsonb ->> 'operator_id' = ?", [$operator->id])->delete();
            CustomerImport::where('operator_id', $operator->id)->delete();
            Customer::where('operator_id', $operator->id)->forceDelete();
            OperatorMembership::where('operator_id', $operator->id)->delete();
            $operator->delete();
            $actor->forceDelete();
        }
    }
}
