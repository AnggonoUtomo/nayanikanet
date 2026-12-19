<?php

namespace Tests\Feature;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageInstallations;
use App\Modules\NusaNet\LocalConnector\Application\Actions\PairInstallation;
use App\Modules\NusaNet\LocalConnector\Application\Actions\ReceiveHeartbeat;
use App\Modules\NusaNet\LocalConnector\Application\Queries\ConnectorCondition;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ConnectorHeartbeatTest extends TestCase
{
    use DatabaseTransactions;

    private function paired(): array
    {
        $old = new ConnectorPairingTest('test_pair_once_identity_nonce_and_revocation_are_bound_without_heartbeat');
        $call = fn ($method, ...$args) => (new \ReflectionMethod($old, $method))->invoke($old, ...$args);
        $f = $call('fixture');
        [$enrollment, $key] = $call('enrollment', $f, $call('issue', $f));
        $r = app(PairInstallation::class)->pair($enrollment);

        return [...$f, 'r' => $r, 'key' => $key, 'enrollment' => $enrollment];
    }

    private function report(array $f, array $extra = []): array
    {
        $d = [...array_intersect_key($f['enrollment'], array_flip(PairInstallation::FIELDS)), 'connector_id' => $f['r']['connector_id'], 'request_id' => (string) Str::uuid(), 'timestamp' => now()->format('Y-m-d\TH:i:sP'), 'version' => '0.2.0', 'health' => 'READY', ...$extra];
        $d['signature'] = base64_encode(sodium_crypto_sign_detached(ReceiveHeartbeat::message($d, $f['r']['credential']), $f['key']));

        return $d;
    }

    public function test_heartbeat_persists_condition_without_activating_router_and_expires_on_read(): void
    {
        $f = $this->paired();
        $this->freezeSecond();
        $d = $this->report($f);
        $out = app(ReceiveHeartbeat::class)->execute($d, $f['r']['credential']);
        $this->assertSame('ONLINE', $out['state']);
        $this->assertTrue($out['compatible']);
        $this->assertFalse($out['writes_available']);
        $c = Connector::findOrFail($f['r']['connector_id']);
        $this->assertSame('0.2.0', $c->version);
        $this->assertSame('READY', $c->health);
        $this->assertSame(1, $c->revision);
        $this->assertNotNull($c->last_seen_at);
        $this->assertSame('PAIRING', $f['p']->fresh()->status);
        $this->assertSame('UNKNOWN', $out['router_state']);
        $this->travel(90)->seconds();
        $this->assertSame('ONLINE', ConnectorCondition::state($c));
        $this->travel(1)->seconds();
        $this->assertSame('STALE', ConnectorCondition::state($c));
        $this->travel(209)->seconds();
        $this->assertSame('STALE', ConnectorCondition::state($c));
        $this->travel(1)->seconds();
        $this->assertSame('OFFLINE', ConnectorCondition::state($c));
        $this->assertStringNotContainsString($f['r']['credential'], json_encode(DB::table('audit_logs')->get()));
    }

    public function test_replay_old_time_tampering_foreign_binding_and_revoked_access_cannot_replace_signal(): void
    {
        $f = $this->paired();
        $a = app(ReceiveHeartbeat::class);
        $d = $this->report($f);
        $a->execute($d, $f['r']['credential']);
        $before = Connector::find($f['r']['connector_id'])->getRawOriginal();
        foreach ([$d, $this->report($f, ['timestamp' => now()->subSeconds(1)->format('Y-m-d\TH:i:sP')]), $this->report($f, ['timestamp' => now()->subMinutes(6)->format('Y-m-d\TH:i:sP')]), $this->report($f, ['timestamp' => now()->addMinute()->format('Y-m-d\TH:i:sP')]), $this->report($f, ['operator_id' => (string) Str::ulid()]), [...$this->report($f), 'health' => 'DEGRADED']] as $bad) {
            try {
                $a->execute($bad, $f['r']['credential']);
                $this->fail('Laporan salah harus ditolak.');
            } catch (HttpException $e) {
                $this->assertContains($e->getStatusCode(), [401, 409]);
            }
            $this->assertSame($before, Connector::find($f['r']['connector_id'])->getRawOriginal());
        }
        app(ManageInstallations::class)->revoke($f['owner'], $f['ctx'], 'installations', $f['r']['connector_id'], ['revision' => 1, 'reason' => 'Akses dicabut saat pengujian', 'request_key' => (string) Str::uuid()]);
        $this->withToken($f['r']['credential'])->postJson('https://localhost/api/connector/v1/heartbeat', $this->report($f))->assertUnauthorized();
        $this->assertSame('REVOKED', ConnectorCondition::state(Connector::find($f['r']['connector_id'])));
    }

    public function test_authenticated_incompatible_version_is_visible_and_can_never_write(): void
    {
        $f = $this->paired();
        foreach ([['version' => '0.1.0'], ['protocol_version' => 2], ['version' => '9.0.0']] as $extra) {
            $this->travel(1)->seconds();
            $out = app(ReceiveHeartbeat::class)->execute($this->report($f, $extra), $f['r']['credential']);
            $this->assertSame('INCOMPATIBLE_VERSION', $out['state']);
            $this->assertSame('0.2.0', $out['minimum_version']);
            $this->assertFalse($out['compatible']);
            $this->assertFalse($out['writes_available']);
            $this->assertFalse(ConnectorCondition::allowsWrites(Connector::find($f['r']['connector_id'])));
        }
        $this->assertSame('PAIRING', $f['p']->fresh()->status);
    }

    public function test_http_strict_payload_and_audit_failure_do_not_update_signal(): void
    {
        $f = $this->paired();
        $d = $this->report($f);
        $this->withToken($f['r']['credential']);
        $this->postJson('http://localhost/api/connector/v1/heartbeat', $d)->assertForbidden();
        $this->postJson('https://localhost/api/connector/v1/heartbeat', [...$d, 'health' => 'password=contoh'])->assertUnprocessable();
        $this->postJson('https://localhost/api/connector/v1/heartbeat', [...$d, 'router_password' => 'rahasia-uji'])->assertUnprocessable()->assertDontSee('rahasia-uji');
        $this->mock(RecordAudit::class, fn ($m) => $m->shouldReceive('execute')->andThrow(new \RuntimeException('Audit tidak tersedia')));
        try {
            app(ReceiveHeartbeat::class)->execute($d, $f['r']['credential']);
            $this->fail('Audit wajib.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Audit tidak tersedia', $e->getMessage());
        }
        $this->assertNull(Connector::find($f['r']['connector_id'])->last_seen_at);
        $this->assertSame(0, DB::table('connector_requests')->where('connector_id', $f['r']['connector_id'])->count());
    }

    public function test_condition_filters_match_age_and_remain_scoped_to_operator(): void
    {
        $f = $this->paired();
        $other = $this->paired();
        app(ReceiveHeartbeat::class)->execute($this->report($f), $f['r']['credential']);
        $this->actingAs($f['owner'])->withSession(['current_operator_id' => $f['op']->id]);
        foreach ([0 => 'ONLINE', 91 => 'STALE', 210 => 'OFFLINE'] as $seconds => $state) {
            $this->travel($seconds)->seconds();
            $page = $this->get('/tenant/connectors?filters[status]='.$state)->assertOk()->viewData('page')['props'];
            $this->assertSame(1, $page['table']['meta']['total']);
            $this->assertSame($state, $page['table']['data'][0]['status']);
            $this->assertSame('Belum diketahui', $page['table']['data'][0]['router_state']);
            $this->assertStringNotContainsString($other['r']['connector_id'], json_encode($page['table']));
            $this->assertStringNotContainsString('credential_hash', json_encode($page));
        }
        $this->get('/tenant/connectors?filters[status]=ONLINE')->assertOk();
        $this->assertSame(0, $this->get('/tenant/connectors?filters[status]=ONLINE')->viewData('page')['props']['table']['meta']['total']);
    }

    public function test_routine_signal_does_not_spam_audit_health_changes_are_recorded_and_old_nonce_is_pruned(): void
    {
        $f = $this->paired();
        $a = app(ReceiveHeartbeat::class);
        $a->execute($this->report($f), $f['r']['credential']);
        $events = DB::table('connector_events')->where('connector_id', $f['r']['connector_id']);
        $count = $events->count();
        DB::table('connector_requests')->insert(['operator_id' => $f['op']->id, 'connector_id' => $f['r']['connector_id'], 'request_id' => (string) Str::uuid(), 'created_at' => now()->subMinutes(11)]);
        $this->travel(1)->seconds();
        $a->execute($this->report($f), $f['r']['credential']);
        $this->assertSame($count, $events->count());
        $this->assertSame(2, DB::table('connector_requests')->where('connector_id', $f['r']['connector_id'])->count());
        $this->travel(1)->seconds();
        $a->execute($this->report($f, ['health' => 'DEGRADED']), $f['r']['credential']);
        $this->assertSame($count + 1, $events->count());
        $this->assertFalse(ConnectorCondition::allowsWrites(Connector::find($f['r']['connector_id'])));
        try {
            DB::transaction(fn () => app(ConnectorCondition::class)->requireWritable($f['op']->id, $f['p']->id, $f['r']['connector_id']));
            $this->fail('Profil belum aktif dan kondisi tidak siap.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
    }

    public function test_disabled_operator_profile_module_and_throttle_fail_closed(): void
    {
        $f = $this->paired();
        $this->withToken($f['r']['credential'])->withServerVariables(['REMOTE_ADDR' => '192.0.2.17']);
        $f['op']->update(['status' => 'SUSPENDED']);
        $this->postJson('https://localhost/api/connector/v1/heartbeat', $this->report($f))->assertUnprocessable();
        $f['op']->update(['status' => 'ACTIVE']);
        app(ManageConnections::class)->transition($f['system'], null, $f['p']->id, ['action' => 'disable', 'revision' => $f['p']->revision, 'reason' => 'Profil dihentikan saat pengujian', 'request_key' => (string) Str::uuid()]);
        $this->postJson('https://localhost/api/connector/v1/heartbeat', $this->report($f))->assertUnprocessable();
        $this->mock(ModuleAvailability::class, fn ($m) => $m->shouldReceive('active')->andReturnUsing(fn ($key) => $key !== 'nusanet.local-connector'));
        for ($i = 0; $i < 8; $i++) {
            $this->postJson('https://localhost/api/connector/v1/heartbeat', $this->report($f))->assertForbidden();
        }
        $this->postJson('https://localhost/api/connector/v1/heartbeat', $this->report($f))->assertTooManyRequests();
        $this->assertNull(Connector::find($f['r']['connector_id'])->last_seen_at);
    }

    public function test_compatible_upgrade_and_recovery_preserve_identity_and_write_guard_checks_profile(): void
    {
        $f = $this->paired();
        $d = [...array_intersect_key($f['enrollment'], array_flip(PairInstallation::FIELDS)), 'connector_id' => $f['r']['connector_id'], 'version' => '0.2.1', 'request_id' => (string) Str::uuid(), 'timestamp' => now()->format('Y-m-d\TH:i:sP')];
        $d['signature'] = base64_encode(sodium_crypto_sign_detached(PairInstallation::message('identity', $d, $f['r']['credential']), $f['key']));
        $this->assertSame('0.2.1', app(PairInstallation::class)->identity($d, $f['r']['credential'])['version']);
        $a = app(ReceiveHeartbeat::class);
        $a->execute($this->report($f, ['version' => '0.1.0']), $f['r']['credential']);
        $this->travel(1)->seconds();
        $out = $a->execute($this->report($f, ['version' => '0.2.1']), $f['r']['credential']);
        $this->assertSame('ONLINE', $out['state']);
        $this->assertTrue($out['compatible']);
        $this->assertTrue(ConnectorCondition::allowsWrites(Connector::find($f['r']['connector_id'])));
        try {
            DB::transaction(fn () => app(ConnectorCondition::class)->requireWritable($f['op']->id, $f['p']->id, $f['r']['connector_id']));
            $this->fail('Sinyal tidak mengaktifkan profil.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
        $this->assertSame('PAIRING', $f['p']->fresh()->status);
    }
}
