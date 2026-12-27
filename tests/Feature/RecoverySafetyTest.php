<?php

namespace Tests\Feature;

use App\Core\Support\RecoveryState;
use App\Modules\NusaNet\RouterOperations\Application\Actions\NetworkJobs;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJobAttempt;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RecoverySafetyTest extends TestCase
{
    use DatabaseTransactions;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = storage_path('app/private/vs024/test-'.bin2hex(random_bytes(8)));
        config(['recovery.root' => $this->root]);
        DB::table('application_recovery_state')->delete();
    }

    public function test_missing_marker_fails_closed_and_is_not_automatically_recreated(): void
    {
        $this->expectException(\RuntimeException::class);
        app(RecoveryState::class)->generation();
    }

    public function test_old_database_cannot_revive_trust_and_interrupted_restore_remains_blocked(): void
    {
        $s = app(RecoveryState::class);
        $s->initialize();
        $old = $s->generation();
        $s->begin('uji-pemulihan');
        $this->assertFalse($s->ready());
        $s->complete();
        $new = $s->generation();
        $this->assertNotSame($old, $new);
        DB::table('application_recovery_state')->where('id', 1)->update(['generation' => $old]);
        $this->assertFalse($s->ready(), 'Database lama tidak boleh mengalahkan penanda privat');
    }

    public function test_corrupt_marker_and_duplicate_initialization_cannot_reset_existing_trust(): void
    {
        $s = app(RecoveryState::class);
        $s->initialize();
        file_put_contents($this->root.'/state.json', '{}');
        $this->assertFalse($s->ready());
        $this->expectException(\RuntimeException::class);
        $s->initialize();
    }

    public function test_restored_jobs_connectors_and_profile_proofs_are_invalidated_without_deleting_history(): void
    {
        $s = app(RecoveryState::class);
        $s->initialize();
        $fixture = new NetworkJobsTest('test_request_is_managed_scoped_idempotent_and_owner_read_only');
        $f = $fixture->fixture();
        $jobs = app(NetworkJobs::class);
        $j = $jobs->request($f['network'], $f['networkContext'], $f['account']->id, $fixture->input());
        $history = DB::table('router_observations')->count();
        $s->begin('uji-pemulihan-jaringan');
        $s->complete();
        $this->assertTrue($s->ready());
        $this->assertSame('SUPERSEDED', $j->fresh()->status);
        $this->assertSame('REVOKED', DB::table('connectors')->where('id', $f['r']['connector_id'])->value('status'));
        $this->assertSame('DEGRADED', DB::table('network_connections')->where('id', $f['router']->network_connection_id)->value('status'));
        $this->assertSame('UNTESTED', $f['router']->fresh()->status);
        $this->assertSame($history, DB::table('router_observations')->count());
        $this->assertFalse($s->freshEvidence(now()->subMinute()->toIso8601String()));
        $this->assertFalse($jobs->acknowledge($j, new NetworkJobAttempt, null, null, null));
    }
}
