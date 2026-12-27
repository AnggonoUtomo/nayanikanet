<?php

namespace Tests\Feature;

use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\BillingFixture;
use Tests\TestCase;

class UiAuthorizationPerformanceTest extends TestCase
{
    use BillingFixture, DatabaseTransactions;

    public function test_ui_permission_snapshot_reduces_repeated_reads_without_caching_server_authorization(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        $f = $this->billingFixture();
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->actingAs($f['actor'])->withSession(['current_operator_id' => $f['op']->id])->get('/tenant/operations')->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThan(350, $queries, 'Tautan UI tidak boleh mengulangi ribuan pemeriksaan identitas.');
        $this->assertNull(app(RequestOperatorContext::class)->uiReadContext);
        DB::table('operator_memberships')->where('user_id', $f['actor']->id)->update(['status' => 'SUSPENDED']);
        $this->expectException(AuthorizationException::class);
        app(ResolveOperatorContext::class)->authorize($f['actor'], $f['ctx']);
    }
}
