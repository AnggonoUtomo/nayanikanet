<?php

namespace Tests\Feature;

use App\Core\Tables\TableRegistry;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\NetworkConnection\Application\Queries\ConnectionEvidence;
use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionVerifier;
use App\Modules\NusaNet\NetworkConnection\Domain\VerificationResult;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\ScriptedConnectionVerifier;
use Tests\TestCase;

class NetworkConnectionTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        app(SyncPermissionRegistry::class)->execute();
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        $owner = User::factory()->create();
        OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $owner->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
        $system = User::factory()->create();
        $system->assignRole('super-system');

        return compact('op', 'owner', 'ctx', 'system');
    }

    private function input(string $mode = 'local_connector'): array
    {
        return ['name' => 'Profil '.Str::random(8), 'mode' => $mode, 'requirements' => match ($mode) {
            'secure_tunnel' => ['peer_identity' => 'peer-contoh'], 'direct_api_ssl' => ['host' => 'router.example.net', 'port' => 8729, 'source_cidrs' => ['203.0.113.10/32']], default => []
        }, 'request_key' => (string) Str::uuid()];
    }

    private function act(User $actor, $ctx, NetworkConnection $p, string $action, array $extra = []): NetworkConnection
    {
        return app(ManageConnections::class)->transition($actor, $ctx, $p->id, ['action' => $action, 'revision' => $p->revision, 'reason' => 'Pemeriksaan contoh pengujian', 'request_key' => (string) Str::uuid(), ...$extra]);
    }

    public function test_modes_draft_submit_review_prepare_and_default_verification_stays_unknown(): void
    {
        extract($this->fixture());
        Http::preventStrayRequests();
        Queue::fake();
        $action = app(ManageConnections::class);
        foreach (['local_connector', 'secure_tunnel', 'direct_api_ssl'] as $mode) {
            $input = $this->input($mode);
            $p = $action->create($owner, $ctx, $input);
            $this->assertSame('DRAFT', $p->status);
            $this->assertSame($p->id, $action->create($owner, $ctx, $input)->id);
            $p = $this->act($owner, $ctx, $p, 'submit');
            $p = $this->act($system, null, $p, 'approve');
            $this->assertSame('PROVISIONING', $p->status);
            $p = $this->act($system, null, $p, 'prepare', ['checklist' => array_fill_keys(NetworkConnection::CHECKLISTS[$mode], true)]);
            $p = $this->act($system, null, $p, 'verify');
            $this->assertNotSame('ACTIVE', $p->status);
            $this->assertSame('UNKNOWN', $p->verification->outcome);
            $this->assertSame('ADAPTER_UNAVAILABLE', $p->verification->code);
        }
        $this->assertSame(3, NetworkConnection::where('operator_id', $op->id)->count());
        Http::assertNothingSent();
        Queue::assertNothingPushed();
    }

    private function prepared(): array
    {
        $f = $this->fixture();
        $p = app(ManageConnections::class)->create($f['owner'], $f['ctx'], $this->input());
        $p = $this->act($f['owner'], $f['ctx'], $p, 'submit');
        $p = $this->act($f['system'], null, $p, 'approve');
        $p = $this->act($f['system'], null, $p, 'prepare', ['checklist' => array_fill_keys(NetworkConnection::CHECKLISTS[$p->mode], true)]);

        return [...$f, 'profile' => $p];
    }

    private function verifier(\Closure $callback): ScriptedConnectionVerifier
    {
        $v = new ScriptedConnectionVerifier($callback);
        app()->instance(ConnectionVerifier::class, $v);

        return $v;
    }

    private function passed($target): VerificationResult
    {
        return new VerificationResult($target->operatorId, $target->connectionId, $target->fingerprint, 'PASSED', array_fill_keys(NetworkConnection::CHECKS[$target->mode], true), CarbonImmutable::now());
    }

    private function invalid(\Closure $call): void
    {
        try {
            $call();
            $this->fail('Tindakan wajib ditolak.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }
    }

    public function test_passed_verification_is_bound_fresh_and_activation_is_separate(): void
    {
        extract($this->prepared());
        $baseline = DB::transactionLevel();
        $verifier = $this->verifier(function ($target) use ($baseline) {
            $this->assertSame($baseline, DB::transactionLevel());

            return $this->passed($target);
        });
        $this->invalid(fn () => $this->act($system, null, $profile, 'activate'));
        $profile = $this->act($system, null, $profile, 'verify');
        $this->assertSame('VERIFYING', $profile->status);
        $this->assertSame('PASSED', $profile->verification->outcome);
        $this->assertSame(1, $verifier->calls);
        $proof = $profile->verification;
        $this->assertTrue(app(ConnectionEvidence::class)->ready($profile->fresh()), json_encode(['operator_match' => $proof->operator_id === $profile->operator_id, 'profile_match' => $proof->connection_id === $profile->id, 'revision' => [$proof->profile_revision, $profile->revision], 'fingerprint' => [$proof->fingerprint, $profile->fresh()->fingerprint()], 'observed' => $proof->observed_at->toIso8601String(), 'expires' => $proof->expires_at->toIso8601String(), 'now' => now()->toIso8601String()]));
        $active = $this->act($system, null, $profile, 'activate');
        $this->assertSame('ACTIVE', $active->status);
        $disabled = $this->act($system, null, $active, 'disable');
        $this->assertSame('DISABLED', $disabled->status);
        $this->assertNull($disabled->verification_id);
    }

    public function test_expired_wrong_identity_missing_checks_and_failures_never_activate(): void
    {
        extract($this->prepared());
        foreach (['expired', 'wrong', 'incomplete', 'failed', 'exception'] as $case) {
            $this->verifier(function ($t) use ($case) {
                if ($case === 'exception') {
                    throw new \RuntimeException('Rahasia palsu tidak boleh keluar');
                }

                return new VerificationResult($case === 'wrong' ? (string) Str::ulid() : $t->operatorId, $t->connectionId, $t->fingerprint, $case === 'failed' ? 'FAILED' : 'PASSED', $case === 'incomplete' ? [] : array_fill_keys(NetworkConnection::CHECKS[$t->mode], true), CarbonImmutable::now()->subMinutes($case === 'expired' ? 6 : 0));
            });
            $profile = $this->act($system, null, $profile, 'verify');
            $this->assertNotSame('PASSED', $profile->verification->outcome);
            $this->assertNotSame('ACTIVE', $profile->status);
            $this->invalid(fn () => $this->act($system, null, $profile, 'activate'));
        }
        $this->verifier(fn ($t) => $this->passed($t));
        $profile = $this->act($system, null, $profile, 'verify');
        $this->travel(6)->minutes();
        $this->invalid(fn () => $this->act($system, null, $profile, 'activate'));
    }

    public function test_old_result_does_not_override_disable_or_newer_verification(): void
    {
        extract($this->prepared());
        $this->verifier(function ($target) use ($system) {
            $this->act($system, null, NetworkConnection::findOrFail($target->connectionId), 'disable');

            return $this->passed($target);
        });
        $profile = $this->act($system, null, $profile, 'verify');
        $this->assertSame('DISABLED', $profile->status);
        $this->assertNull($profile->verification_id);
        $profile = $this->act($system, null, $profile, 'prepare', ['checklist' => array_fill_keys(NetworkConnection::CHECKLISTS[$profile->mode], true)]);
        $this->verifier(function ($target, $n) use ($system) {
            if ($n === 1) {
                $this->act($system, null, NetworkConnection::findOrFail($target->connectionId), 'verify');
            }

            return $n === 1 ? new VerificationResult($target->operatorId, $target->connectionId, $target->fingerprint, 'FAILED', [], CarbonImmutable::now()) : $this->passed($target);
        });
        $profile = $this->act($system, null, $profile, 'verify');
        $this->assertSame('PASSED', $profile->verification->outcome);
        $this->assertSame('VERIFYING', $profile->status);
    }

    public function test_metadata_secret_fields_versions_idempotence_and_audit_rollback(): void
    {
        extract($this->fixture());
        $service = app(ManageConnections::class);
        foreach ([['mode' => 'hotspot'], ['password' => 'secret'], ['requirements' => ['password' => 'secret']]] as $bad) {
            $this->invalid(fn () => $service->create($owner, $ctx, [...$this->input(), ...$bad]));
        }
        foreach ([['host' => 'https://router.example.net'], ['host' => '127.0.0.1'], ['source_cidrs' => ['0.0.0.0/0']], ['source_cidrs' => ['192.168.1.0/24']], ['port' => 1.5], ['tls_verify' => false]] as $bad) {
            $i = $this->input('direct_api_ssl');
            $i['requirements'] = [...$i['requirements'], ...$bad];
            $this->invalid(fn () => $service->create($owner, $ctx, $i));
        }
        $input = $this->input();
        $profile = $service->create($owner, $ctx, $input);
        $this->invalid(fn () => $service->create($owner, $ctx, [...$input, 'name' => 'Nama berbeda']));
        $profile = $this->act($owner, $ctx, $profile, 'submit');
        $this->invalid(fn () => $this->act($system, null, $profile, 'approve', ['revision' => 1]));
        $profile = $this->act($system, null, $profile, 'reject');
        $this->assertSame('REJECTED', $profile->status);
        $profile = $this->act($owner, $ctx, $profile, 'update', ['name' => 'Draf diperbaiki', 'mode' => 'local_connector', 'requirements' => []]);
        $this->assertSame('DRAFT', $profile->status);
        $this->mock(RecordAudit::class)->shouldReceive('execute')->once()->andThrow(new \RuntimeException('Audit gagal'));
        try {
            $this->act($owner, $ctx, $profile, 'submit');
            $this->fail('Audit wajib.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Audit gagal', $e->getMessage());
        }
        $this->assertSame('DRAFT', $profile->fresh()->status);
    }

    public function test_http_roles_isolation_supporting_metadata_and_fresh_context(): void
    {
        extract($this->fixture());
        $profile = app(ManageConnections::class)->create($owner, $ctx, $this->input('direct_api_ssl'));
        $expected = 1;
        foreach (['owner', 'admin', 'cashier', 'network-admin'] as $role) {
            $user = User::factory()->create();
            OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $user->id, 'role_key' => $role, 'status' => 'ACTIVE']);
            $this->flushSession();
            $this->actingAs($user)->withSession(['current_operator_id' => $op->id]);
            $read = $this->get('/tenant/network-connections');
            $read->assertStatus($role === 'cashier' ? 403 : 200);
            if ($role !== 'cashier') {
                $this->get('/tenant/network-connections/'.$profile->id)->assertOk()->assertDontSee('request_hash');
                $this->assertSame($expected, $read->viewData('page')['props']['table']['meta']['total']);
            }
            $this->post('/tenant/network-connections', $this->input())->assertStatus(in_array($role, ['owner', 'network-admin']) ? 303 : 403);
            if (in_array($role, ['owner', 'network-admin'])) {
                $expected++;
            }
            $this->post('/platform/network-connections/'.$profile->id.'/transition', [])->assertForbidden();
        }
        $other = $this->fixture();
        $this->flushSession();
        $this->actingAs($other['owner'])->withSession(['current_operator_id' => $other['op']->id]);
        $this->get('/tenant/network-connections/'.$profile->id)->assertNotFound();
        $this->get('/tenant/network-connections?view='.(string) Str::ulid())->assertNotFound();
        try {
            app(TableRegistry::class)->definition('tenant.network-connections.'.$op->id, $other['owner']);
            $this->fail('Tabel asing wajib ditolak.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        OperatorMembership::where('operator_id', $other['op']->id)->where('user_id', $other['owner']->id)->update(['status' => 'SUSPENDED']);
        $this->get('/tenant/network-connections')->assertForbidden();
    }

    public function test_super_admin_review_requires_permission_and_retries_do_not_duplicate(): void
    {
        extract($this->fixture());
        $p = app(ManageConnections::class)->create($owner, $ctx, $this->input());
        $p = $this->act($owner, $ctx, $p, 'submit');
        $admin = User::factory()->create();
        $admin->assignRole('super-admin');
        $this->actingAs($admin);
        $response = $this->get('/platform/network-connections')->assertOk();
        $this->assertArrayHasKey('platform.network-connections.index', $response->viewData('page')['props']['ziggy']['routes']);
        $this->get('/platform/network-connections/'.$p->id)->assertOk();
        $input = ['action' => 'approve', 'revision' => $p->revision, 'reason' => 'Profil sudah diperiksa', 'request_key' => (string) Str::uuid()];
        $this->post('/platform/network-connections/'.$p->id.'/transition', $input)->assertStatus(303);
        $this->post('/platform/network-connections/'.$p->id.'/transition', array_reverse($input, true))->assertStatus(303);
        $this->assertSame(1, DB::table('connection_events')->where('connection_id', $p->id)->where('action', 'approve')->count());
        Role::findByName('super-admin')->revokePermissionTo('platform.network-connections.review');
        $this->post('/platform/network-connections/'.$p->id.'/transition', $input)->assertForbidden();
    }
}
