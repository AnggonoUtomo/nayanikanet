<?php

namespace Tests\Feature;

use App\Modules\NusaNet\NetworkConnection\Application\Actions\DirectProvisioning;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\DirectRegistry;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\DirectRuntime;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Jobs\VerifyDirectConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\RouterOperations\Application\Actions\ManageRouters;
use App\Modules\NusaNet\RouterOperations\Application\Actions\RunDirectRead;
use App\Modules\NusaNet\RouterOperations\Application\Queries\NetworkAccountEvidence;
use App\Modules\NusaNet\RouterOperations\Domain\RouterAccessGateway;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class DirectApiSslTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        app(SyncPermissionRegistry::class)->execute();
        Queue::fake();
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        $owner = User::factory()->create();
        OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $owner->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
        $system = User::factory()->create();
        $system->assignRole('super-system');
        $p = app(ManageConnections::class)->create($owner, $ctx, ['name' => 'Langsung sintetis', 'mode' => 'direct_api_ssl', 'requirements' => ['host' => '1.1.1.1', 'port' => 8729, 'source_cidrs' => ['8.8.8.8/32']], 'request_key' => (string) Str::uuid()]);
        foreach ([[$owner, $ctx, 'submit'], [$system, null, 'approve']] as [$u, $c, $action]) {
            $p = app(ManageConnections::class)->transition($u, $c, $p->id, ['action' => $action, 'revision' => $p->revision, 'reason' => 'Penyiapan sintetis tanpa jaringan', 'request_key' => (string) Str::uuid()]);
        }
        $target = ['transport' => 'direct_api_ssl', 'operator_id' => $op->id, 'connection_id' => $p->id, 'peer_id' => 'target-test', 'host' => '1.1.1.1', 'address' => '1.1.1.1', 'port' => 8729, 'service_port' => 8729, 'source_cidrs' => ['8.8.8.8/32'], 'server_name' => 'router.example.com', 'ca_pem' => '', 'fingerprint' => str_repeat('a', 64)];
        $registry = $this->createStub(DirectRegistry::class);
        $registry->method('target')->willReturn($target);
        $registry->method('reader')->willReturn(['read_command' => ['reader']]);
        app()->instance(DirectRegistry::class, $registry);

        return compact('op', 'owner', 'ctx', 'system', 'p', 'target');
    }

    private function input(NetworkConnection $p): array
    {
        return ['revision' => $p->revision, 'reader_key' => 'lab', 'target_key' => 'target-test', 'username' => 'reader-test', 'password' => 'synthetic-direct-secret'];
    }

    public function test_direct_jobs_require_fresh_binding_and_do_not_duplicate_observations(): void
    {
        extract($this->fixture());
        $t = app(DirectProvisioning::class)->save($system, $p->id, $this->input($p));
        $observation = ['identity' => 'Fixture', 'version' => '7.25.3', 'model' => 'CHR', 'architecture' => 'x86_64', 'uptime' => '1h', 'fingerprint' => str_repeat('a', 64), 'client' => 'native-read/1', 'permissions' => 'read,api', 'capabilities' => ['profile' => true, 'secret' => true, 'active' => true], 'profiles' => [], 'secrets' => [], 'active' => []];
        $runtime = $this->createStub(DirectRuntime::class);
        $runtime->method('inspect')->willReturn(['code' => 'COMPLETED', 'observed_at' => now()->toIso8601String(), 'direct_verified' => true, 'observation' => $observation]);
        app()->instance(DirectRuntime::class, $runtime);
        foreach (['prepare', 'verify', 'activate'] as $action) {
            $p = app(ManageConnections::class)->transition($system, null, $p->id, ['action' => $action, 'revision' => $p->fresh()->revision, 'reason' => 'Uji sintetis tanpa perangkat nyata', 'request_key' => (string) Str::uuid(), ...($action === 'prepare' ? ['checklist' => array_fill_keys(NetworkConnection::CHECKLISTS['direct_api_ssl'], true)] : [])]);
            if ($action === 'verify') {
                $this->assertNull($p->verification_id);
                (new VerifyDirectConnection($system->id, $p->id, $p->revision, $p->attempt_id))->handle();
                $p = $p->fresh();
            }
        }
        $this->assertSame('ACTIVE', $p->status);
        $ctx = app(ResolveOperatorContext::class)->resolve($system, $op->id);
        $manage = app(ManageRouters::class);
        $r = $manage->create($system, $ctx, ['name' => 'Router langsung sintetis', 'network_connection_id' => $p->id, 'connector_id' => null, 'reference' => 'router-uji', 'request_key' => (string) Str::uuid()]);
        $this->assertSame($t->id, $r->direct_provision_id);
        $this->assertNull($r->connector_id);
        $j = $manage->request($system, $ctx, $r->id, ['revision' => $r->revision, 'type' => 'PPP_DISCOVER', 'reason' => 'Baca sintetis tanpa jaringan', 'request_key' => (string) Str::uuid()]);
        $runner = app(RunDirectRead::class);
        $runner->execute($j->id);
        $runner->execute($j->id);
        $this->assertSame('SUCCEEDED', $j->fresh()->status);
        $this->assertSame(1, DB::table('router_observations')->where('job_id', $j->id)->count());
        $this->assertSame('LIMITED', $r->fresh()->status);
        $this->assertTrue(app(NetworkAccountEvidence::class)->read($r->fresh())['ready']);
        $j2 = $manage->request($system, $ctx, $r->id, ['revision' => $r->fresh()->revision, 'type' => 'PPP_DISCOVER', 'reason' => 'Uji revisi akses berubah', 'request_key' => (string) Str::uuid()]);
        $t->increment('binding_revision');
        $runner->execute($j2->id);
        $this->assertSame('SUPERSEDED', $j2->fresh()->status);
        $this->assertSame(0, DB::table('router_observations')->where('job_id', $j2->id)->count());
        $j3 = $manage->request($system, $ctx, $r->id, ['revision' => $r->fresh()->revision, 'type' => 'PPP_DISCOVER', 'reason' => 'Baca baru setelah rotasi akses', 'request_key' => (string) Str::uuid()]);
        $runner->execute($j3->id);
        $this->assertSame('SUCCEEDED', $j3->fresh()->status);
    }

    public function test_central_provision_encrypts_and_invalidates_previous_evidence(): void
    {
        extract($this->fixture());
        $t = app(DirectProvisioning::class)->save($system, $p->id, $this->input($p));
        $raw = DB::table('direct_provisions')->where('id', $t->id)->first();
        $this->assertNotSame('synthetic-direct-secret', $raw->password);
        $this->assertNotSame('reader-test', $raw->username);
        $this->assertStringNotContainsString('synthetic-direct-secret', $t->toJson());
        $this->assertSame($p->revision + 1, $p->fresh()->revision);
        $this->assertNull($p->fresh()->verification_id);
        $this->expectException(AuthorizationException::class);
        app(DirectProvisioning::class)->save($owner, $p->id, $this->input($p->fresh()));
    }

    public function test_runtime_rejects_stale_misbound_unrestricted_and_secret_results(): void
    {
        extract($this->fixture());
        $t = app(DirectProvisioning::class)->save($system, $p->id, $this->input($p));
        foreach (['none', 'operator', 'clock', 'source', 'identity', 'secret', 'write', 'dns'] as $fault) {
            $runtime = new class($fault) extends DirectRuntime
            {
                public function __construct(private string $fault) {}

                protected function process(array $command, array $input): array
                {
                    unset($input['username'], $input['password']);
                    $o = ['identity' => 'Fixture', 'version' => '7.25.3', 'model' => 'CHR', 'architecture' => 'x86_64', 'uptime' => '1h', 'fingerprint' => str_repeat('a', 64), 'client' => 'native-read/1', 'permissions' => 'read,api', 'capabilities' => ['profile' => true, 'secret' => true, 'active' => true], 'profiles' => [], 'secrets' => [], 'active' => []];
                    if ($this->fault === 'identity') {
                        $o['fingerprint'] = str_repeat('b', 64);
                    }
                    if ($this->fault === 'secret') {
                        $o['password'] = 'must-never-leak';
                    }
                    if ($this->fault === 'write') {
                        $o['permissions'] = 'read,api,write';
                    }

                    return [...$input, 'protocol' => 'server-read/1', 'operator_id' => $this->fault === 'operator' ? (string) Str::ulid() : $input['operator_id'], 'code' => $this->fault === 'dns' ? 'TARGET_CHANGED' : 'COMPLETED', 'source_restricted' => $this->fault !== 'source', 'observed_at' => ($this->fault === 'clock' ? now()->subMinutes(10) : now())->toIso8601String(), 'observation' => $this->fault === 'dns' ? null : $o];
                }
            };
            $r = $runtime->inspect($p->fresh(), $t);
            $this->assertSame($fault === 'none', $r['code'] === 'COMPLETED', $fault);
            $this->assertStringNotContainsString('must-never-leak', json_encode($r));
            if ($fault !== 'none') {
                $this->assertNull($r['observation'], $fault);
            }
        }
    }

    public function test_http_hides_credentials_and_cleans_old_input_on_all_failures(): void
    {
        extract($this->fixture());
        $url = '/platform/network-connections/'.$p->id.'/direct';
        $this->actingAs($owner)->from('/account')->post($url, $this->input($p))->assertForbidden();
        $this->assertNull(session()->getOldInput('password'));
        $this->actingAs($system)->from('/platform/network-connections/'.$p->id)->post($url, [...$this->input($p), 'username' => ''])->assertSessionHasErrors('username');
        $this->assertNull(session()->getOldInput('password'));
        $this->actingAs($system)->post($url, $this->input($p))->assertRedirect();
        $response = $this->actingAs($system)->get('/platform/network-connections/'.$p->id);
        $response->assertOk();
        $this->assertStringNotContainsString('synthetic-direct-secret', $response->getContent());
        $this->assertStringNotContainsString('reader-test', $response->getContent());
        $audits = DB::table('audit_logs')->where('subject_id', $p->id)->get()->toJson();
        $this->assertStringNotContainsString('synthetic-direct-secret', $audits);
        $this->assertStringNotContainsString('reader-test', $audits);
    }

    public function test_registry_binds_profile_requirements_and_reader_changes_invalidate_evidence(): void
    {
        extract($this->fixture());
        app()->forgetInstance(DirectRegistry::class);
        $registry = app(DirectRegistry::class);
        $root = storage_path('framework/testing/direct-'.Str::uuid());
        mkdir($root, 0700, true);
        $policy = $root.'/policy.json';
        $file = $root.'/registry.json';
        config(['direct_api_ssl.registry' => $file]);
        file_put_contents($file, json_encode(['version' => 1, 'readers' => ['lab' => ['policy' => $policy, 'read_command' => ['reader']]]], JSON_THROW_ON_ERROR));
        file_put_contents($policy, json_encode(['version' => 1, 'peers' => [$target]], JSON_THROW_ON_ERROR));
        chmod($file, 0600);
        chmod($policy, 0600);
        try {
            $this->assertSame(1, count($registry->options($op->id, $p->id)));
            $t = app(DirectProvisioning::class)->save($system, $p->id, $this->input($p));
            $transport = app(RouterAccessGateway::class);
            $this->assertTrue($transport->directReady($p->fresh(), $t));
            file_put_contents($file, json_encode(['version' => 1, 'readers' => ['lab' => ['policy' => $policy, 'read_command' => ['different-reader']]]], JSON_THROW_ON_ERROR));
            $this->assertFalse($transport->directReady($p->fresh(), $t));
            $target['source_cidrs'] = ['1.1.1.1/32'];
            file_put_contents($policy, json_encode(['version' => 1, 'peers' => [$target]], JSON_THROW_ON_ERROR));
            $this->assertSame([], $registry->options($op->id, $p->id));
            $this->assertSame([], $registry->options((string) Str::ulid(), $p->id));
        } finally {
            unlink($policy);
            unlink($file);
            rmdir($root);
        }
    }
}
