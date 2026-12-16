<?php

namespace Tests\Feature;

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Seeders\OperatorDemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperatorSchemaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_operator_and_json_settings_persist_with_ulids_and_tenant_unique_keys(): void
    {
        $this->assertSame('nayanikanet_testing', DB::connection()->getDatabaseName());
        $a = Operator::factory()->create();
        $b = Operator::factory()->create();
        foreach ([$a, $b] as $operator) {
            $this->assertTrue(Str::isUlid($operator->id));
            OperatorSetting::create(['operator_id' => $operator->id, 'key' => 'billing.issue_day', 'type' => 'integer', 'value' => $operator->is($a) ? 2 : 5]);
        }
        $this->assertSame(2, OperatorSetting::where('operator_id', $a->id)->firstOrFail()->value);
        $this->assertSame(5, OperatorSetting::where('operator_id', $b->id)->firstOrFail()->value);
        $this->assertSame('DRAFT', $a->status);
    }

    public function test_duplicate_codes_and_setting_keys_invalid_status_type_and_foreign_keys_are_rejected(): void
    {
        $operator = Operator::factory()->create();
        $row = ['id' => (string) Str::ulid(), 'operator_id' => $operator->id, 'key' => 'billing.issue_day', 'type' => 'integer', 'value' => '1', 'created_at' => now(), 'updated_at' => now()];
        DB::table('operator_settings')->insert($row);
        $cases = [
            fn () => DB::table('operators')->insert(['id' => (string) Str::ulid(), 'code' => $operator->code, 'name' => 'Duplikat', 'status' => 'DRAFT', 'timezone' => 'Asia/Jakarta', 'created_at' => now(), 'updated_at' => now()]),
            fn () => DB::table('operators')->where('id', $operator->id)->update(['status' => 'INVALID']),
            fn () => DB::table('operator_settings')->insert([...$row, 'id' => (string) Str::ulid()]),
            fn () => DB::table('operator_settings')->insert([...$row, 'id' => (string) Str::ulid(), 'key' => 'bad', 'type' => 'secret']),
            fn () => DB::table('operator_settings')->insert([...$row, 'id' => (string) Str::ulid(), 'operator_id' => (string) Str::ulid()]),
            fn () => DB::table('operator_settings')->insert([...$row, 'id' => (string) Str::ulid(), 'key' => 'bad-user', 'updated_by' => (string) Str::ulid()]),
            fn () => DB::table('operators')->where('id', $operator->id)->delete(),
        ];
        foreach ($cases as $case) {
            try {
                DB::transaction($case);
                $this->fail('Batasan PostgreSQL harus menolak data tidak sah.');
            } catch (QueryException $exception) {
                $this->assertStringStartsWith('23', $exception->getCode());
            }
        }
    }

    public function test_demo_seeder_is_repeatable_and_does_not_replace_existing_values_or_create_users(): void
    {
        $users = DB::table('users')->count();
        $this->seed(OperatorDemoSeeder::class);
        $operator = Operator::where('code', 'DEMO-NUSANET')->firstOrFail();
        $operator->update(['name' => 'Nama yang sudah disunting']);
        OperatorSetting::where('operator_id', $operator->id)->where('key', 'billing.issue_day')->update(['value' => '7']);
        $this->seed(OperatorDemoSeeder::class);
        $this->assertSame(1, Operator::where('code', 'DEMO-NUSANET')->count());
        $this->assertSame('DRAFT', $operator->fresh()->status);
        $this->assertSame('Nama yang sudah disunting', $operator->fresh()->name);
        $this->assertSame(7, OperatorSetting::where('operator_id', $operator->id)->where('key', 'billing.issue_day')->first()->value);
        $this->assertSame($users, DB::table('users')->count());
    }
}
