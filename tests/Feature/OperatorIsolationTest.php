<?php

namespace Tests\Feature;

use App\Modules\NusaNet\OperatorManagement\Application\Queries\OperatorSettingsQuery;
use App\Modules\NusaNet\OperatorManagement\Domain\Contracts\OperatorAccess;
use App\Modules\NusaNet\OperatorManagement\Domain\Contracts\OperatorScopedJob;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Http\Middleware\RequireOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\OperatorJobMiddleware;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\Support\TestOperatorAccess;
use Tests\TestCase;

class OperatorIsolationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_web_export_and_sessionless_api_probe_reject_cross_tenant_ids(): void
    {
        $actor = User::factory()->create();
        $a = Operator::factory()->create(['status' => 'ACTIVE']);
        $b = Operator::factory()->create(['status' => 'ACTIVE']);
        $access = new TestOperatorAccess;
        $access->grants[$actor->id][$a->id] = 'owner';
        $this->app->instance(OperatorAccess::class, $access);
        $first = OperatorSetting::create(['operator_id' => $a->id, 'key' => 'billing.issue_day', 'type' => 'integer', 'value' => 2]);
        $other = OperatorSetting::create(['operator_id' => $b->id, 'key' => 'billing.issue_day', 'type' => 'integer', 'value' => 7]);
        Route::middleware(['auth', RequireOperatorContext::class])->get('/_tests/api/{operator}/{setting}', function (Request $request, string $operator, string $setting) {
            return app(OperatorSettingsQuery::class)->find($request->user(), app(RequestOperatorContext::class)->current, $setting)->only('key', 'value');
        });
        Route::middleware(['web', 'auth', RequireOperatorContext::class])->get('/_tests/export/{operator}', function (Request $request) {
            return app(OperatorSettingsQuery::class)->for($request->user(), app(RequestOperatorContext::class)->current)->get(['key', 'value']);
        });
        $this->actingAs($actor)->getJson('/_tests/api/'.$a->id.'/'.$first->id)->assertOk()->assertJsonPath('value', 2);
        $this->getJson('/_tests/api/'.$a->id.'/'.$other->id)->assertNotFound();
        $this->getJson('/_tests/api/'.$b->id.'/'.$other->id)->assertForbidden();
        $this->getJson('/_tests/api/'.$a->id.'/'.$first->id.'?operator_id='.$b->id)->assertForbidden();
        $this->withSession(['current_operator_id' => $a->id])->getJson('/_tests/export/'.$a->id)->assertOk()->assertExactJson([['key' => 'billing.issue_day', 'value' => 2]]);
        $this->getJson('/_tests/export/'.$b->id)->assertForbidden();
        $this->assertNull(app(RequestOperatorContext::class)->current);
    }

    public function test_job_rechecks_access_and_clears_context_after_success_failure_and_revocation(): void
    {
        $actor = User::factory()->create();
        $operator = Operator::factory()->create(['status' => 'ACTIVE']);
        $access = new TestOperatorAccess;
        $access->grants[$actor->id][$operator->id] = 'owner';
        $this->app->instance(OperatorAccess::class, $access);
        $job = new class($actor->id, $operator->id) implements OperatorScopedJob
        {
            public function __construct(private string $actor, private string $operator) {}

            public function actorId(): string
            {
                return $this->actor;
            }

            public function operatorId(): string
            {
                return $this->operator;
            }
        };
        $middleware = app(OperatorJobMiddleware::class);
        $middleware->handle($job, function () use ($operator): void {
            $this->assertSame($operator->id, app(RequestOperatorContext::class)->current->operatorId);
        });
        $this->assertNull(app(RequestOperatorContext::class)->current);
        try {
            $middleware->handle($job, fn () => throw new \RuntimeException('Kegagalan handler uji'));
        } catch (\RuntimeException) {
        }
        $this->assertNull(app(RequestOperatorContext::class)->current);
        $access->grants = [];
        $called = false;
        try {
            $middleware->handle($job, function () use (&$called): void {
                $called = true;
            });
            $this->fail('Akses dicabut harus ditolak.');
        } catch (AuthorizationException) {
            $this->assertFalse($called);
            $this->assertNull(app(RequestOperatorContext::class)->current);
        }
    }
}
