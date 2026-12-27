<?php

namespace Tests\Feature;

use App\Modules\NusaNet\CustomerService\Application\Actions\ManageCustomer;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageInternetPackage;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageServiceLocation;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageSubscription;
use App\Modules\NusaNet\CustomerService\Application\Queries\SubscriptionData;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\NusaNetUiAuthorization;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\RouterOperations\Application\Actions\ManageNetworkAccounts;
use App\Modules\NusaNet\RouterOperations\Application\Queries\NetworkAccountEvidence;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkAccount;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\IsolatedTaskDatabase;
use Tests\TestCase;

class NetworkAccountMappingTest extends TestCase
{
    use DatabaseTransactions;

    private function callFixture(string $method, array $args = [])
    {
        $old = new RouterReadOperationsTest('test_multiple_routers_registration_replay_and_tenant_permissions');

        return (new \ReflectionMethod($old, $method))->invoke($old, ...$args);
    }

    private function fixture(): array
    {
        $this->assertTrue(IsolatedTaskDatabase::allowed(), 'Fixture hanya untuk database testing atau target VS-024 dengan penanda yang cocok.');
        $f = $this->callFixture('fixture');
        $f['router'] = $this->callFixture('register', [$f]);
        $this->observe($f);
        $this->assertTrue(app(NetworkAccountEvidence::class)->read($f['router'])['ready'], json_encode([
            'router' => $f['router']->only('revision', 'status', 'fingerprint', 'latest_job_id', 'observation_id'),
            'job' => DB::table('router_read_jobs')->where('id', $f['router']->latest_job_id)->first(['router_revision', 'profile_revision', 'connector_revision', 'status', 'type']),
            'profile' => DB::table('network_connections')->where('id', $f['p']->id)->first(['revision', 'status']),
            'connector' => DB::table('connectors')->where('id', $f['r']['connector_id'])->first(['revision', 'last_seen_at', 'version']),
            'observation' => DB::table('router_observations')->where('id', $f['router']->observation_id)->first(['data', 'observed_at', 'code']),
        ]));
        $customer = app(ManageCustomer::class)->create($f['owner'], $f['ctx'], ['number' => 'PP-001', 'name' => 'Pelanggan pemetaan sintetis', 'phone' => '081234567890', 'notes' => '', 'status' => 'ACTIVE']);
        $loc = app(ManageServiceLocation::class)->create($f['owner'], $f['ctx'], $customer->id, ['address' => 'Lokasi pengujian']);
        $pkg = app(ManageInternetPackage::class)->create($f['owner'], $f['ctx'], ['code' => 'PPP20', 'name' => 'Contoh 20', 'speed_label' => '20 Mbps', 'monthly_price' => 150000, 'active' => true, 'description' => '']);
        $f['subscription'] = app(ManageSubscription::class)->create($f['owner'], $f['ctx'], ['customer_id' => $customer->id, 'location_id' => $loc->id, 'package_id' => $pkg->id, 'billing_start_at' => '2026-12-01', 'request_key' => (string) Str::uuid()]);

        return $f;
    }

    private function observe(array $f, array $secrets = []): void
    {
        $job = $this->callFixture('request', [$f, $f['router']]);
        $lease = $this->callFixture('send', [$f, 'lease'])['job'];
        $this->callFixture('send', [$f, 'ack', ['job_id' => $job->id, 'lease_id' => $lease['lease_id']]]);
        $result = $this->callFixture('completed', [$lease]);
        $result['observation']['fingerprint'] = hash('sha256', $f['router']->id);
        if ($secrets) {
            $result['observation']['secrets'] = $secrets;
        }
        $this->callFixture('send', [$f, 'result', $result]);
        $f['router']->refresh();
    }

    private function input(array $f): array
    {
        return ['action' => 'match', 'router_id' => $f['router']->id, 'ppp_username' => 'pelanggan', 'subscription_id' => $f['subscription']->id, 'observation_id' => $f['router']->observation_id, 'reason' => 'Identitas pelanggan sudah dicocokkan', 'request_key' => (string) Str::uuid()];
    }

    private function transition(array $f, NetworkAccount $m, string $action, array $extra = []): NetworkAccount
    {
        $owner = $action === 'approve';

        return app(ManageNetworkAccounts::class)->transition($owner ? $f['owner'] : $f['network'], $owner ? $f['ctx'] : $f['networkContext'], $m->id, ['action' => $action, 'revision' => $m->revision, 'reason' => 'Keputusan pengujian pemetaan', 'request_key' => (string) Str::uuid(), ...$extra]);
    }

    private function invalid(\Closure $fn, string $field): void
    {
        try {
            $fn();
            $this->fail('Permintaan wajib ditolak: '.$field);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
    }

    public function test_lifecycle_retry_release_history_and_no_router_or_billing_side_effects(): void
    {
        $f = $this->fixture();
        Http::preventStrayRequests();
        Queue::fake();
        $jobs = DB::table('router_read_jobs')->count();
        $business = DB::table('subscriptions')->orderBy('id')->get()->toJson();
        $a = app(ManageNetworkAccounts::class);
        $input = $this->input($f);
        $m = $a->match($f['network'], $f['networkContext'], $input);
        $this->assertSame('MATCHED', $m->status);
        $this->assertSame($m->id, $a->match($f['network'], $f['networkContext'], $input)->id);
        $this->invalid(fn () => $this->transition($f, $m, 'manage'), 'action');
        $m = $this->transition($f, $m, 'approve');
        $this->assertSame(['disabled'], $m->managed_fields);
        $m = $this->transition($f, $m, 'manage');
        $this->assertSame('MANAGED', $m->status);
        $m = $this->transition($f, $m, 'release');
        $this->assertSame('RELEASED', $m->status);
        $this->assertSame(4, DB::table('network_account_events')->where('network_account_id', $m->id)->count());
        $again = $a->match($f['network'], $f['networkContext'], $this->input($f));
        $this->assertNotSame($m->id, $again->id);
        $this->assertSame($jobs, DB::table('router_read_jobs')->count());
        $this->assertSame($business, DB::table('subscriptions')->orderBy('id')->get()->toJson());
        Http::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_target_conflict_stale_evidence_revision_and_exact_identity(): void
    {
        $f = $this->fixture();
        $a = app(ManageNetworkAccounts::class);
        $m = $a->match($f['network'], $f['networkContext'], $this->input($f));
        $this->invalid(fn () => $a->match($f['network'], $f['networkContext'], $this->input($f)), 'subscription_id');
        $this->invalid(fn () => $this->transition($f, $m, 'approve', ['revision' => 9]), 'revision');
        $this->observe($f, [['.id' => '*99', 'name' => 'pelanggan', 'profile' => 'paket', 'service' => 'pppoe', 'disabled' => 'false']]);
        $m = $this->transition($f, $m, 'approve');
        $this->assertSame('APPROVED', $m->status, 'Perubahan .id saja tetap identitas yang sama');
        $this->observe($f, [['.id' => '*99', 'name' => 'pelanggan', 'profile' => 'paket-baru', 'service' => 'pppoe', 'disabled' => 'false']]);
        $this->invalid(fn () => $this->transition($f, $m, 'manage'), 'observation_id');
        $this->travel(6)->minutes();
        $this->invalid(fn () => $this->transition($f, $m, 'manage'), 'observation_id');
        $this->assertSame('RELEASED', $this->transition($f, $m, 'release')->status);
    }

    public function test_roles_tenant_scope_and_audit_failure_roll_back(): void
    {
        $f = $this->fixture();
        $a = app(ManageNetworkAccounts::class);
        try {
            $a->match($f['owner'], $f['ctx'], $this->input($f));
            $this->fail('Owner tidak boleh mencocokkan');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }
        $this->actingAs($f['owner'])->withSession(['current_operator_id' => $f['op']->id])->get('/tenant/network-accounts')->assertOk()->assertInertia(fn ($p) => $p->component('NusaNet/NetworkAccounts/Index')->has('table.data', 0)->has('subscriptions', 0));
        $this->assertTrue(app(NusaNetUiAuthorization::class)->allows($f['network'], $f['networkContext'], 'tenant.network-accounts.match'));
        $this->assertFalse(app(NusaNetUiAuthorization::class)->allows($f['owner'], $f['ctx'], 'tenant.network-accounts.match'));
        foreach (['admin', 'cashier'] as $role) {
            $u = User::factory()->create();
            OperatorMembership::create(['operator_id' => $f['op']->id, 'user_id' => $u->id, 'role_key' => $role, 'status' => 'ACTIVE']);
            $this->actingAs($u)->withSession(['current_operator_id' => $f['op']->id])->get('/tenant/network-accounts')->assertForbidden();
        }
        $this->mock(RecordAudit::class, fn ($mock) => $mock->shouldReceive('execute')->once()->andThrow(new \RuntimeException('Audit gagal')));
        try {
            $a->match($f['network'], $f['networkContext'], $this->input($f));
            $this->fail('Audit gagal wajib menggagalkan pemetaan');
        } catch (\RuntimeException $e) {
            $this->assertSame('Audit gagal', $e->getMessage());
        }
        $this->assertSame(0, NetworkAccount::where('operator_id', $f['op']->id)->count());
    }

    public function test_operator_isolation_permissions_replay_and_secret_allowlist(): void
    {
        $f = $this->fixture();
        $a = app(ManageNetworkAccounts::class);
        $other = $this->fixture();
        try {
            $a->match($f['network'], $f['networkContext'], [...$this->input($f), 'subscription_id' => $other['subscription']->id]);
            $this->fail('Langganan operator lain diterima');
        } catch (ModelNotFoundException) {
            $this->assertTrue(true);
        }
        $this->invalid(fn () => $a->match($f['network'], $f['networkContext'], [...$this->input($f), 'password' => 'kolom-terlarang']), 'form');
        $this->invalid(fn () => $a->match($f['network'], $f['networkContext'], [...$this->input($f), 'ppp_username' => 'Pelanggan']), 'observation_id');
        $input = $this->input($f);
        $m = $a->match($f['network'], $f['networkContext'], $input);
        $this->invalid(fn () => $a->match($f['network'], $f['networkContext'], [...$input, 'reason' => 'Isi berbeda dengan kunci sama']), 'request_key');
        try {
            $a->transition($f['network'], $f['networkContext'], $m->id, ['action' => 'approve', 'revision' => 1, 'reason' => 'Tidak boleh menyetujui sendiri', 'request_key' => (string) Str::uuid()]);
            $this->fail('Admin Jaringan menyetujui');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }
        $this->actingAs($f['owner'])->withSession(['current_operator_id' => $f['op']->id])->get('/tenant/network-accounts')->assertOk()->assertInertia(fn ($p) => $p->has('table.data', 1)->where('table.data.0.can.approve', true)->where('table.data.0.can.match', false)->has('subscriptions', 0));
        $this->actingAs($other['network'])->withSession(['current_operator_id' => $other['op']->id])->post('/tenant/network-accounts/'.$m->id.'/transitions', ['action' => 'release', 'revision' => 1, 'reason' => 'Tidak boleh lintas operator', 'request_key' => (string) Str::uuid()])->assertNotFound();
        $this->actingAs($f['system'])->withSession(['current_operator_id' => $f['op']->id])->get('/tenant/network-accounts')->assertOk()->assertInertia(fn ($p) => $p->where('table.data.0.can.approve', true)->where('table.data.0.can.release', true));
        $approve = ['action' => 'approve', 'revision' => 1, 'reason' => 'Persetujuan untuk target tepat', 'request_key' => (string) Str::uuid()];
        $approved = $a->transition($f['owner'], $f['ctx'], $m->id, $approve);
        $this->assertSame(2, $a->transition($f['owner'], $f['ctx'], $m->id, $approve)->revision);
        $this->assertSame(2, DB::table('network_account_events')->where('network_account_id', $m->id)->count());
        $this->invalid(fn () => $this->transition($f, $approved, 'manage', ['managed_fields' => ['password']]), 'form');
    }

    public function test_duplicate_usernames_missing_target_and_connection_revision_are_not_adoptable(): void
    {
        $f = $this->fixture();
        $a = app(ManageNetworkAccounts::class);
        $base = ['name' => 'pelanggan', 'profile' => 'paket', 'service' => 'pppoe', 'disabled' => 'false'];
        $this->observe($f, [['.id' => '*1', ...$base], ['.id' => '*2', ...$base]]);
        $this->invalid(fn () => $a->match($f['network'], $f['networkContext'], $this->input($f)), 'observation_id');
        $this->actingAs($f['network'])->withSession(['current_operator_id' => $f['op']->id])->get('/tenant/network-accounts')->assertOk()->assertInertia(fn ($p) => $p->has('table.data', 1)->where('table.data.0.status', 'CONFLICT')->where('table.data.0.can.match', false));
        $this->observe($f);
        $m = $a->match($f['network'], $f['networkContext'], $this->input($f));
        $this->observe($f, [['.id' => '*3', ...$base, 'name' => 'nama-baru']]);
        $this->invalid(fn () => $this->transition($f, $m, 'approve'), 'observation_id');
        $this->actingAs($f['owner'])->withSession(['current_operator_id' => $f['op']->id])->get('/tenant/network-accounts')->assertInertia(fn ($p) => $p->where('table.data.0.status', 'UNMATCHED')->where('table.data.0.can.release', true));
        $this->observe($f);
        DB::table('connectors')->where('id', $f['r']['connector_id'])->increment('revision');
        $this->invalid(fn () => $this->transition($f, $m, 'approve'), 'observation_id');
        $this->assertSame('RELEASED', $this->transition($f, $m, 'release')->status);
    }

    public function test_database_unique_guards_and_operator_lock_cover_competing_requests(): void
    {
        $f = $this->fixture();
        $m = app(ManageNetworkAccounts::class)->match($f['network'], $f['networkContext'], $this->input($f));
        try {
            DB::transaction(fn () => DB::table('network_accounts')->insert([...$m->getAttributes(), 'id' => (string) Str::ulid()]));
            $this->fail('DB menerima kepemilikan ganda');
        } catch (QueryException $e) {
            $this->assertSame('23505', $e->getCode());
        }
        // Kunci operator yang dipakai Action mencegah permintaan kedua berjalan bersamaan.
        $cfg = config('database.connections.pgsql');
        config(['database.connections.mapping_competitor' => $cfg]);
        $second = DB::connection('mapping_competitor');
        $committedOperator = (string) Str::ulid();
        try {
            $second->table('operators')->insert(['id' => $committedOperator, 'code' => 'LOCK-'.strtoupper($committedOperator), 'name' => 'Fixture kunci sementara', 'status' => 'ACTIVE', 'revision' => 1]);
            DB::beginTransaction();
            DB::table('operators')->where('id', $committedOperator)->lockForUpdate()->first();
            $second->statement("SET lock_timeout = '150ms'");
            $second->beginTransaction();
            try {
                $second->table('operators')->where('id', $committedOperator)->lockForUpdate()->first();
                $this->fail('Kunci operator tidak menghalangi transaksi kedua.');
            } catch (QueryException $e) {
                $this->assertSame('55P03', $e->getCode());
            } finally {
                $second->rollBack();
                DB::rollBack();
            }
        } finally {
            $second->table('operators')->where('id', $committedOperator)->delete();
            DB::disconnect('mapping_competitor');
        }
    }

    public function test_impersonation_is_read_only_and_observation_timestamp_keeps_its_instant(): void
    {
        DB::statement("SET LOCAL TIME ZONE 'Asia/Jakarta'");
        $f = $this->fixture();
        $observed = CarbonImmutable::parse(DB::table('router_observations')->where('id', $f['router']->observation_id)->value('observed_at'));
        $this->assertLessThan(5, abs(now()->diffInSeconds($observed)));
        $a = app(ManageNetworkAccounts::class);
        $m = $a->match($f['network'], $f['networkContext'], $this->input($f));
        $imp = app(ImpersonationContext::class);
        $imp->session = new ImpersonationSession;
        try {
            foreach (['match', 'approve', 'manage', 'release'] as $ability) {
                $actor = $ability === 'approve' ? $f['owner'] : $f['network'];
                $ctx = $ability === 'approve' ? $f['ctx'] : $f['networkContext'];
                $this->assertFalse(Gate::forUser($actor)->allows($ability, [NetworkAccount::class, $ctx]));
            }
        } finally {
            $imp->clear();
        }
        $this->assertSame('MATCHED', $m->fresh()->status);
    }

    public function test_http_keeps_username_spaces_and_does_not_match_a_different_account(): void
    {
        $f = $this->fixture();
        $base = ['profile' => 'paket', 'service' => 'pppoe', 'disabled' => 'false'];
        $this->observe($f, [['.id' => '*1', 'name' => 'pelanggan', ...$base], ['.id' => '*2', 'name' => ' pelanggan ', ...$base]]);
        $this->actingAs($f['network'])->withSession(['current_operator_id' => $f['op']->id])->post('/tenant/network-accounts', [...$this->input($f), 'ppp_username' => ' pelanggan '])->assertRedirect('/tenant/network-accounts');
        $this->assertDatabaseHas('network_accounts', ['router_id' => $f['router']->id, 'ppp_username' => ' pelanggan ', 'status' => 'MATCHED']);
        $this->assertDatabaseMissing('network_accounts', ['router_id' => $f['router']->id, 'ppp_username' => 'pelanggan']);
    }

    public function test_same_username_on_two_routers_has_separate_ownership(): void
    {
        $f = $this->fixture();
        $other = $f;
        $other['router'] = $this->callFixture('register', [$f, 'router-b']);
        $this->observe($other);
        $s = $f['subscription'];
        $other['subscription'] = app(ManageSubscription::class)->create($f['owner'], $f['ctx'], ['customer_id' => $s->customer_id, 'location_id' => $s->location_id, 'package_id' => $s->package_id, 'billing_start_at' => '2026-12-01', 'request_key' => (string) Str::uuid()]);
        $a = app(ManageNetworkAccounts::class);
        $one = $a->match($f['network'], $f['networkContext'], $this->input($f));
        $two = $a->match($other['network'], $other['networkContext'], $this->input($other));
        $this->assertNotSame($one->id, $two->id);
        $this->assertNotSame($one->router_id, $two->router_id);
        $this->assertSame($one->ppp_username, $two->ppp_username);
    }

    public function test_deleted_customer_is_not_eligible_and_old_match_retry_does_not_restore_ownership(): void
    {
        $f = $this->fixture();
        $a = app(ManageNetworkAccounts::class);
        $input = $this->input($f);
        $m = $a->match($f['network'], $f['networkContext'], $input);
        DB::table('customers')->where('id', $f['subscription']->customer_id)->update(['deleted_at' => now()]);
        $this->invalid(fn () => $this->transition($f, $m, 'approve'), 'subscription_id');
        $this->assertSame([], app(SubscriptionData::class)->networkOptions($f['network'], $f['networkContext']));
        $m = $this->transition($f, $m, 'release');
        $this->assertSame('RELEASED', $a->match($f['network'], $f['networkContext'], $input)->status);
        $this->assertSame(2, DB::table('network_account_events')->where('network_account_id', $m->id)->count());
    }
}
