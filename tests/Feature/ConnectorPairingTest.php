<?php

namespace Tests\Feature;

use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageInstallations;
use App\Modules\NusaNet\LocalConnector\Application\Actions\PairInstallation;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ConnectorPairingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_transport_throttle_and_issue_audit_rollback_fail_closed(): void
    {
        $f = $this->fixture();
        $token = $this->issue($f);
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('https://localhost/api/connector/v1/pair', ['token' => 'tidak-sah'])->assertUnprocessable();
        }
        $this->postJson('https://localhost/api/connector/v1/pair', ['token' => 'tidak-sah'])->assertTooManyRequests();
        $draft = app(ManageConnections::class)->create($f['owner'], $f['ctx'], ['name' => 'Belum disetujui', 'mode' => 'local_connector', 'requirements' => [], 'request_key' => (string) Str::uuid()]);
        try {
            $this->issue($f, ['connection_id' => $draft->id, 'revision' => $draft->revision]);
            $this->fail('Draf belum layak dipasangkan.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
        $this->mock(RecordAudit::class, fn ($m) => $m->shouldReceive('execute')->andThrow(new \RuntimeException('Audit penerbitan gagal')));
        try {
            $this->issue($f);
            $this->fail('Audit wajib.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Audit penerbitan gagal', $e->getMessage());
        }
        $this->assertNull(DB::table('connector_pairing_tokens')->where('id', $token['id'])->value('revoked_at'));
        $this->assertSame(1, DB::table('connector_pairing_tokens')->where('operator_id', $f['op']->id)->count());
    }

    private function fixture(): array
    {
        app(SyncPermissionRegistry::class)->execute();
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        $owner = User::factory()->create();
        OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $owner->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
        $system = User::factory()->create();
        $system->assignRole('super-system');
        $p = app(ManageConnections::class)->create($owner, $ctx, ['name' => 'Connector uji', 'mode' => 'local_connector', 'requirements' => [], 'request_key' => (string) Str::uuid()]);
        foreach (['submit', 'approve', 'prepare'] as $step) {
            $p = app(ManageConnections::class)->transition($step === 'submit' ? $owner : $system, $step === 'submit' ? $ctx : null, $p->id, ['action' => $step, 'revision' => $p->revision, 'reason' => 'Penyiapan contoh pengujian', 'request_key' => (string) Str::uuid(), ...($step === 'prepare' ? ['checklist' => array_fill_keys(NetworkConnection::CHECKLISTS['local_connector'], true)] : [])]);
        }

        return compact('op', 'owner', 'ctx', 'system', 'p');
    }

    private function issue(array $f, array $extra = []): array
    {
        return app(ManageInstallations::class)->issue($f['owner'], $f['ctx'], ['connection_id' => $f['p']->id, 'revision' => $f['p']->revision, 'name' => 'Perangkat pengujian', 'reason' => 'Pemasangan perangkat contoh', 'request_key' => (string) Str::uuid(), ...$extra]);
    }

    public function test_issued_secret_is_not_stored_and_reissue_revokes_old_token(): void
    {
        $f = $this->fixture();
        $a = $this->issue($f);
        $b = $this->issue($f);
        $this->assertNotSame($a['token'], $b['token']);
        $this->assertNotNull(DB::table('connector_pairing_tokens')->where('id', $a['id'])->value('revoked_at'));
        $this->assertSame(hash('sha256', $b['token']), DB::table('connector_pairing_tokens')->where('id', $b['id'])->value('token_hash'));
        $this->assertStringNotContainsString($b['token'], json_encode(DB::table('audit_logs')->get()));
        $this->assertSame('PAIRING', $f['p']->fresh()->status);
    }

    private function enrollment(array $f, array $token, array $extra = []): array
    {
        $key = sodium_crypto_sign_keypair();
        $d = ['operator_id' => $f['op']->id, 'network_connection_id' => $f['p']->id, 'installation_id' => (string) Str::uuid(), 'platform' => 'windows/amd64', 'version' => '0.1.0', 'protocol_version' => 1, 'request_id' => (string) Str::uuid(), 'timestamp' => now()->format('Y-m-d\TH:i:sP'), 'public_key' => base64_encode(sodium_crypto_sign_publickey($key)), 'token' => $token['token'], ...$extra];
        $d['signature'] = base64_encode(sodium_crypto_sign_detached(PairInstallation::message('pair', $d, $d['token']), sodium_crypto_sign_secretkey($key)));

        return [$d, sodium_crypto_sign_secretkey($key)];
    }

    private function identity(array $enrollment, array $response, string $key, array $extra = []): array
    {
        $d = [...array_intersect_key($enrollment, array_flip(PairInstallation::FIELDS)), 'connector_id' => $response['connector_id'], 'request_id' => (string) Str::uuid(), 'timestamp' => now()->format('Y-m-d\TH:i:sP'), ...$extra];
        $d['signature'] = base64_encode(sodium_crypto_sign_detached(PairInstallation::message('identity', $d, $response['credential']), $key));

        return $d;
    }

    public function test_pair_once_identity_nonce_and_revocation_are_bound_without_heartbeat(): void
    {
        $f = $this->fixture();
        $token = $this->issue($f);
        [$d,$key] = $this->enrollment($f, $token);
        $pair = app(PairInstallation::class)->pair($d);
        $c = Connector::findOrFail($pair['connector_id']);
        $this->assertSame('OFFLINE', $c->status);
        $this->assertNull($c->last_seen_at);
        $this->assertSame(hash('sha256', base64_decode($d['public_key'])), $c->public_key_fingerprint);
        $this->assertStringNotContainsString($pair['credential'], json_encode($c));
        $i = $this->identity($d, $pair, $key);
        $this->assertSame('PAIRED_NO_HEARTBEAT', app(PairInstallation::class)->identity($i, $pair['credential'])['state']);
        foreach ([fn () => app(PairInstallation::class)->pair($d), fn () => app(PairInstallation::class)->identity($i, $pair['credential'])] as $attempt) {
            try {
                $attempt();
                $this->fail('Pengulangan harus ditolak.');
            } catch (HttpException $e) {
                $this->assertSame(409, $e->getStatusCode());
            }
        }
        app(ManageInstallations::class)->revoke($f['owner'], $f['ctx'], 'installations', $c->id, ['revision' => 1, 'reason' => 'Perangkat diganti secara terkontrol', 'request_key' => (string) Str::uuid()]);
        try {
            app(PairInstallation::class)->identity($this->identity($d, $pair, $key), $pair['credential']);
            $this->fail('Akses dicabut.');
        } catch (HttpException $e) {
            $this->assertSame(401, $e->getStatusCode());
        }
        $this->assertSame('REVOKED', $c->fresh()->status);
        $this->assertSame('PAIRING', $f['p']->fresh()->status);
        $this->assertSame(1, Connector::where('operator_id', $f['op']->id)->count());
        $this->assertSame(3, DB::table('connector_events')->where('operator_id', $f['op']->id)->count());
    }

    public function test_pairing_rejects_wrong_tenant_expiry_revocation_tampering_versions_and_incomplete_data(): void
    {
        $f = $this->fixture();
        $a = app(PairInstallation::class);
        foreach (['tenant', 'profile', 'expired', 'revoked', 'signature', 'version', 'protocol', 'secret', 'old_time'] as $case) {
            $t = $this->issue($f);
            [$d] = $this->enrollment($f, $t, match ($case) {
                'tenant' => ['operator_id' => (string) Str::ulid()],'profile' => ['network_connection_id' => (string) Str::ulid()],'version' => ['version' => '9.0.0'],'protocol' => ['protocol_version' => 2],'old_time' => ['timestamp' => now()->subMinutes(6)->format('Y-m-d\TH:i:sP')],default => []
            });
            if ($case === 'expired') {
                DB::table('connector_pairing_tokens')->where('id', $t['id'])->update(['expires_at' => now()->subMinute()->toIso8601String()]);
            }
            if ($case === 'revoked') {
                app(ManageInstallations::class)->revoke($f['system'], null, 'tokens', $t['id'], ['revision' => 1, 'reason' => 'Token tidak akan digunakan', 'request_key' => (string) Str::uuid()]);
            }
            if ($case === 'signature') {
                $d['signature'] = base64_encode(str_repeat('x', 64));
            }
            if ($case === 'secret') {
                $d['router_password'] = 'tidak-boleh';
            }
            try {
                $a->pair($d);
                $this->fail('Kasus '.$case.' harus ditolak.');
            } catch (ValidationException|HttpException $e) {
                $this->assertTrue(true);
            }
        }
        $this->assertSame(0, Connector::where('operator_id', $f['op']->id)->count());
    }

    public function test_retry_conflict_and_audit_failure_do_not_publish_or_consume_credentials(): void
    {
        $f = $this->fixture();
        $request = (string) Str::uuid();
        $t = $this->issue($f, ['request_key' => $request]);
        $this->assertNull($this->issue($f, ['request_key' => $request])['token']);
        try {
            $this->issue($f, ['request_key' => $request, 'name' => 'Berbeda']);
            $this->fail('Kunci berbeda isi.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
        [$d] = $this->enrollment($f, $t);
        $this->mock(RecordAudit::class, fn ($m) => $m->shouldReceive('execute')->andThrow(new \RuntimeException('Audit ditolak')));
        try {
            app(PairInstallation::class)->pair($d);
            $this->fail('Audit wajib.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Audit ditolak', $e->getMessage());
        }
        $this->assertNull(DB::table('connector_pairing_tokens')->where('id', $t['id'])->value('used_at'));
        $this->assertSame(0, Connector::where('operator_id', $f['op']->id)->count());
    }

    public function test_https_api_enrollment_and_identity_reject_plain_http_and_profile_disable(): void
    {
        $f = $this->fixture();
        $t = $this->issue($f);
        [$d,$key] = $this->enrollment($f, $t);
        $this->postJson('http://localhost/api/connector/v1/pair', $d)->assertForbidden();
        $this->postJson('https://localhost/api/connector/v1/pair', [...$d, 'version' => '0.0.0'])->assertStatus(426);
        $r = $this->postJson('https://localhost/api/connector/v1/pair', $d)->assertCreated()->assertHeader('Cache-Control', 'no-store, private')->json();
        $i = $this->identity($d, $r, $key);
        $this->withToken($r['credential'])->postJson('https://localhost/api/connector/v1/identity', $i)->assertOk()->assertJsonPath('state', 'PAIRED_NO_HEARTBEAT');
        app(ManageConnections::class)->transition($f['system'], null, $f['p']->id, ['action' => 'disable', 'revision' => $f['p']->revision, 'reason' => 'Profil dinonaktifkan pusat', 'request_key' => (string) Str::uuid()]);
        $this->withToken($r['credential'])->postJson('https://localhost/api/connector/v1/identity', $this->identity($d, $r, $key))->assertUnprocessable();
        $this->assertNull(Connector::find($r['connector_id'])->last_seen_at);
    }

    public function test_identity_rejects_foreign_binding_signature_version_time_and_disabled_operator(): void
    {
        $f = $this->fixture();
        [$d,$key] = $this->enrollment($f, $this->issue($f));
        $a = app(PairInstallation::class);
        $r = $a->pair($d);
        foreach ([['installation_id' => (string) Str::uuid()], ['operator_id' => (string) Str::ulid()], ['version' => '9.0.0'], ['timestamp' => now()->subMinutes(7)->format('Y-m-d\TH:i:sP')]] as $extra) {
            try {
                $a->identity($this->identity($d, $r, $key, $extra), $r['credential']);
                $this->fail('Identitas tidak cocok.');
            } catch (HttpException|ModelNotFoundException $e) {
                $this->assertTrue(true);
            }
        }
        $i = $this->identity($d, $r, $key);
        $i['signature'] = base64_encode(str_repeat('x', 64));
        try {
            $a->identity($i, $r['credential']);
            $this->fail('Tanda tangan tidak cocok.');
        } catch (HttpException $e) {
            $this->assertSame(401, $e->getStatusCode());
        }
        $f['op']->update(['status' => 'SUSPENDED']);
        try {
            $a->identity($this->identity($d, $r, $key), $r['credential']);
            $this->fail('Operator dicabut.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
    }

    public function test_web_roles_hidden_secrets_cross_tenant_and_revoked_membership(): void
    {
        $f = $this->fixture();
        $t = $this->issue($f);
        [$d] = $this->enrollment($f, $t);
        $r = app(PairInstallation::class)->pair($d);
        $expected = 1;
        foreach (['owner', 'admin', 'cashier', 'network-admin'] as $role) {
            $u = User::factory()->create();
            OperatorMembership::create(['operator_id' => $f['op']->id, 'user_id' => $u->id, 'role_key' => $role, 'status' => 'ACTIVE']);
            $this->flushSession();
            $this->actingAs($u)->withSession(['current_operator_id' => $f['op']->id]);
            $read = $this->get('/tenant/connectors');
            $read->assertStatus($role === 'cashier' ? 403 : 200);
            if ($role !== 'cashier') {
                $read->assertDontSee($t['token'])->assertDontSee($r['credential'])->assertDontSee('credential_hash')->assertDontSee('public_key"');
                $this->assertSame($expected, $read->viewData('page')['props']['table']['meta']['total']);
            }
            $this->postJson('/tenant/connectors/tokens', [])->assertStatus(in_array($role, ['owner', 'network-admin']) ? 422 : 403);
            $this->postJson('/platform/connectors/tokens', [])->assertForbidden();
            $this->post('/tenant/connectors/installations/'.$r['connector_id'].'/revoke', ['revision' => 1, 'reason' => 'Uji akses perubahan', 'request_key' => (string) Str::uuid()])->assertStatus(in_array($role, ['owner', 'network-admin']) ? 303 : 403);
            if ($role === 'owner') {
                $expected++;
                $r['connector_id'] = app(PairInstallation::class)->pair($this->enrollment($f, $this->issue($f))[0])['connector_id'];
            }
        }
        $other = $this->fixture();
        $this->flushSession();
        $this->actingAs($other['owner'])->withSession(['current_operator_id' => $other['op']->id]);
        $this->post('/tenant/connectors/installations/'.$r['connector_id'].'/revoke', ['revision' => 1, 'reason' => 'Profil asing ditolak', 'request_key' => (string) Str::uuid()])->assertNotFound();
        $this->get('/tenant/connectors?view='.(string) Str::ulid())->assertNotFound();
        OperatorMembership::where('operator_id', $other['op']->id)->where('user_id', $other['owner']->id)->update(['status' => 'SUSPENDED']);
        $this->get('/tenant/connectors')->assertForbidden();
    }

    public function test_platform_routes_transport_caps_and_fresh_permission(): void
    {
        $f = $this->fixture();
        $u = User::factory()->create();
        $u->assignRole('super-admin');
        $this->actingAs($u);
        $page = $this->get('/platform/connectors')->assertOk();
        $this->assertArrayHasKey('platform.connectors.index', $page->viewData('page')['props']['ziggy']['routes']);
        $this->postJson('/platform/connectors/tokens', ['operator_id' => $f['op']->id, 'connection_id' => $f['p']->id, 'revision' => $f['p']->revision, 'name' => 'Pusat contoh', 'reason' => 'Pusat menyiapkan instalasi', 'request_key' => (string) Str::uuid()])->assertCreated()->assertJsonStructure(['token', 'expires_at']);
        Role::findByName('super-admin')->revokePermissionTo('platform.connectors.issue');
        $this->postJson('/platform/connectors/tokens', [])->assertForbidden();
        $this->post('https://localhost/api/connector/v1/pair', [])->assertStatus(415);
        $this->call('POST', 'https://localhost/api/connector/v1/pair', [], [], [], ['CONTENT_TYPE' => 'application/json'], str_repeat('x',16385))->assertStatus(413);
    }
}
