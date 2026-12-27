<?php

namespace Tests\Feature;

use App\Modules\NusaNet\CustomerService\Application\Actions\ManageCustomer;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\Impersonation\Application\Actions\StartImpersonation;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TenantSupportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_customer_android_access_is_read_only_even_in_controlled_support(): void
    {
        $actor = $this->actor();
        [$op, $owner] = $this->target();
        $context = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
        $customer = app(ManageCustomer::class)->create($owner, $context, ['number' => 'SUP-ANDROID', 'name' => 'Pelanggan dukungan', 'phone' => '081234567890', 'status' => 'ACTIVE']);
        $this->start($actor, $op, $owner, 'controlled_write');
        $this->get('/tenant/customers/'.$customer->id)->assertInertia(fn (Assert $p) => $p
            ->where('customerAccess.exists', false)->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('tenant.customer-access.view') && ! collect($permissions)->contains('tenant.customer-access.manage')));
        $this->post('/tenant/customers/'.$customer->id.'/access', ['action' => 'disable', 'revision' => 0])->assertForbidden();
        $this->assertSame(0, DB::table('customer_accounts')->where('customer_id', $customer->id)->count());
    }

    protected function prepareCookiesForRequest(): array
    {
        $this->withCookie(config('session.cookie'), app('session')->getId());

        return parent::prepareCookiesForRequest();
    }

    private function actor(string $role = 'super-system'): User
    {
        app(SyncPermissionRegistry::class)->execute();
        $u = User::factory()->create();
        $u->assignRole($role);
        if ($role === 'super-admin') {
            $u->givePermissionTo('system.impersonation.start');
        }

        return $u;
    }

    private function target(string $role = 'owner'): array
    {
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        $u = User::factory()->create();
        $m = OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $u->id, 'role_key' => $role, 'status' => 'ACTIVE']);

        return [$op, $u, $m];
    }

    private function start(User $actor, Operator $op, User $target, string $mode = 'read_only', int $duration = 15): ImpersonationSession
    {
        $this->actingAs($actor)->post('/system/impersonation', ['operator_id' => $op->id, 'target_user_id' => $target->id, 'mode' => $mode, 'duration' => $duration, 'reason' => 'Membantu pemeriksaan operator lokal'])->assertRedirect('/dashboard')->assertSessionHasNoErrors();

        return ImpersonationSession::findOrFail(session(StartImpersonation::MARKER));
    }

    public function test_operator_is_required_and_real_membership_targets_are_listed(): void
    {
        $existingSessions = ImpersonationSession::count();
        $a = $this->actor();
        [$op,$target] = $this->target();
        $outsider = User::factory()->create();
        $this->actingAs($a)->get('/system/impersonation')->assertInertia(fn (Assert $p) => $p->where('targets', function ($rows) use ($op, $target, $outsider) {
            $matches = collect($rows)->where('operator_id', $op->id)->values();
            $this->assertCount(1, $matches);
            $this->assertSame($target->id, $matches[0]['id']);
            $this->assertSame('owner', $matches[0]['role_key']);
            $this->assertFalse(collect($rows)->contains('id', $outsider->id));

            return true;
        }));
        $this->postJson('/system/impersonation', ['target_user_id' => $target->id, 'mode' => 'read_only', 'duration' => 15, 'reason' => 'Membantu pemeriksaan operator lokal'])->assertUnprocessable();
        $this->assertSame($existingSessions, ImpersonationSession::count());
    }

    public function test_read_only_support_has_visible_scope_and_cannot_write_or_switch_then_stop_clears_context(): void
    {
        $a = $this->actor();
        [$op,$target] = $this->target();
        $s = $this->start($a, $op, $target);
        $this->get('/tenant/settings')->assertInertia(fn (Assert $p) => $p->where('auth.user.id', $target->id)->where('impersonation.operator.id', $op->id)->where('impersonation.role', 'Owner')->where('settings.canUpdate', false));
        $this->put('/tenant/settings', [])->assertForbidden();
        $this->get('/tenant/select')->assertForbidden();
        $this->post('/tenant/context', ['operator_id' => $op->id])->assertForbidden();
        $this->post('/system/impersonation/stop')->assertRedirect('/dashboard');
        $this->assertFalse(session()->has('current_operator_id'));
        $this->assertSame('manual', $s->fresh()->ended_reason);
        $this->assertSame(0, OperatorMembership::where('user_id', $a->id)->count());
    }

    public function test_controlled_settings_writes_audit_both_actors_but_security_and_other_operator_are_blocked(): void
    {
        $a = $this->actor();
        [$op,$target] = $this->target();
        $other = Operator::factory()->create(['status' => 'ACTIVE']);
        OperatorMembership::create(['operator_id' => $other->id, 'user_id' => $target->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $s = $this->start($a, $op, $target, 'controlled_write');
        $r = $this->get('/tenant/settings')->assertOk();
        $version = $r->viewData('page')['props']['settings']['version'];
        $this->put('/tenant/settings', ['group' => 'billing', 'version' => $version, 'values' => ['billing.issue_day' => 3]])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(3, OperatorSetting::where('operator_id', $op->id)->where('key', 'billing.issue_day')->value('value'));
        $audit = DB::table('audit_logs')->where('event', 'operator.settings.updated')->sole();
        $this->assertSame($a->id, $audit->actor_id);
        $this->assertSame($target->id, $audit->effective_actor_id);
        $this->assertSame($s->id, $audit->impersonation_session_id);
        $this->assertSame($op->id, json_decode($audit->context, true)['operator_id']);
        foreach (['methods', 'connection'] as $group) {
            $this->put('/tenant/settings', ['group' => $group, 'version' => $version, 'values' => ['payment.methods' => ['cash']]])->assertForbidden();
        }
        $this->post('/tenant/members', [])->assertForbidden();
        $this->get('/tenant/settings?operator_id='.$other->id)->assertForbidden();
        $this->withSession(['current_operator_id' => $other->id]);
        session()->save();
        $this->get('/tenant')->assertForbidden();
    }

    public function test_expiration_and_membership_revision_end_support_before_handler(): void
    {
        $a = $this->actor();
        [$op,$target,$member] = $this->target('cashier');
        $s = $this->start($a, $op, $target, 'read_only', 1);
        $this->travel(2)->minutes();
        $this->post('/tenant/context', [])->assertForbidden();
        $this->assertSame('expired', $s->fresh()->ended_reason);
        $this->assertFalse(session()->has('current_operator_id'));
        $this->travelBack();
        $s = $this->start($a, $op, $target);
        $member->update(['role_key' => 'network-admin']);
        $this->get('/tenant')->assertRedirect('/dashboard');
        $this->assertSame('access_revoked', $s->fresh()->ended_reason);
    }

    public function test_force_stop_requires_owner_or_system_permission_and_records_actual_stopper(): void
    {
        $a = $this->actor('super-admin');
        [$op,$target] = $this->target('admin');
        $s = $this->start($a, $op, $target);
        $this->flushSession();
        session()->save();
        $this->app['auth']->forgetGuards();
        $other = $this->actor('super-admin');
        $this->actingAs($other)->post('/system/impersonation/'.$s->id.'/end')->assertForbidden();
        $this->assertNull($s->fresh()->ended_at);
        $system = $this->actor();
        $this->flushSession();
        session()->save();
        $this->actingAs($system)->post('/system/impersonation/'.$s->id.'/end')->assertRedirect();
        $this->assertSame('forced', $s->fresh()->ended_reason);
        $this->assertDatabaseHas('audit_logs', ['event' => 'impersonation.force_stopped', 'actor_id' => $system->id, 'impersonation_session_id' => $s->id]);
    }

    public function test_four_roles_keep_effective_access_and_settings_audit_failure_rolls_back(): void
    {
        $actor = $this->actor();
        foreach (OperatorMembership::ROLES as $key => $label) {
            [$op,$target] = $this->target($key);
            $this->start($actor, $op, $target);
            $this->get('/tenant')->assertOk()->assertInertia(fn (Assert $p) => $p->where('role', $label)->where('auth.user.id', $target->id));
            if (in_array($key, ['cashier', 'network-admin'])) {
                $this->get('/tenant/settings')->assertForbidden();
            }
            $this->post('/system/impersonation/stop')->assertRedirect();
        }
        [$op,$target] = $this->target();
        $this->start($actor, $op, $target, 'controlled_write');
        $version = $this->get('/tenant/settings')->viewData('page')['props']['settings']['version'];
        $this->mock(RecordAudit::class)->shouldReceive('execute')->andThrow(new \RuntimeException('Audit dukungan uji gagal'));
        $this->withoutExceptionHandling();
        try {
            $this->put('/tenant/settings', ['group' => 'billing', 'version' => $version, 'values' => ['billing.issue_day' => 3]]);
            $this->fail('Audit wajib');
        } catch (\RuntimeException) {
        }
        $this->assertSame(0, OperatorSetting::where('operator_id', $op->id)->count());
    }

    public function test_missing_write_permission_and_suspended_operator_fail_closed(): void
    {
        $actor = $this->actor('super-admin');
        [$op,$target] = $this->target();
        $session = $this->start($actor, $op, $target, 'controlled_write');
        $actor->roles->first()->revokePermissionTo('platform.support.update_settings');
        $this->put('/tenant/settings', [])->assertForbidden();
        $op->update(['status' => 'SUSPENDED']);
        $this->get('/tenant')->assertRedirect('/dashboard');
        $this->assertSame('access_revoked', $session->fresh()->ended_reason);
    }

    public function test_customer_support_is_read_only_even_in_controlled_write_mode(): void
    {
        $actor = $this->actor();
        [$operator, $target] = $this->target();
        $this->start($actor, $operator, $target, 'controlled_write');
        $this->get('/tenant/customers')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('tenant.customers.view') && ! collect($permissions)->contains('tenant.customers.create')));
        $this->post('/tenant/customers', [])->assertForbidden();
        $this->post('/tenant/customers/preview', [])->assertForbidden();
        $this->post('/tenant/customers/commit', [])->assertForbidden();
        $this->get('/tenant/customers/import')->assertForbidden();
        $this->get('/tenant/packages')->assertOk()->assertInertia(fn (Assert $page) => $page->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('tenant.packages.view') && collect($permissions)->contains('tenant.locations.view') && ! collect($permissions)->contains('tenant.packages.update') && ! collect($permissions)->contains('tenant.locations.create')));
        $this->post('/tenant/packages', [])->assertForbidden();
        $this->get('/tenant/subscriptions')->assertOk()->assertInertia(fn (Assert $page) => $page->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('tenant.subscriptions.view') && collect($permissions)->contains('tenant.subscriptions.view_sensitive') && ! collect($permissions)->contains('tenant.subscriptions.create')));
        $this->post('/tenant/subscriptions', [])->assertForbidden();
        $this->get('/tenant/invoices')->assertOk();
        $this->get('/tenant/payments')->assertOk();
        $this->get('/tenant/billing-report')->assertOk();
        $this->get('/tenant/network-connections')->assertOk();
        $this->get('/tenant/connectors')->assertOk();
        $this->get('/tenant/connector-jobs')->assertOk();
        $this->get('/tenant/routers')->assertOk();
        $this->post('/tenant/routers', [])->assertForbidden();
        $this->post('/tenant/routers/'.(string) Str::ulid().'/requests', [])->assertForbidden();
        $this->post('/tenant/connector-jobs', [])->assertForbidden();
        $this->get('/tenant/connector-jobs/'.(string) Str::ulid().'/diagnostics')->assertForbidden();
        $this->post('/tenant/connectors/tokens', [])->assertForbidden();
        $this->get('/tenant/connectors/downloads/windows-amd64')->assertForbidden();
        $this->post('/tenant/network-connections', [])->assertForbidden();
        $this->post('/tenant/billing-report/export', ['token' => 'invalid'])->assertForbidden();
        $this->post('/tenant/invoices/'.(string) Str::ulid().'/payments', [])->assertForbidden();
        $this->post('/tenant/payments/'.(string) Str::ulid().'/void', [])->assertForbidden();
        $this->post('/tenant/invoices', ['period' => '2026-12', 'mode' => 'draft'])->assertForbidden();
        $this->post('/tenant/invoices/'.(string) Str::ulid().'/transition', ['action' => 'void', 'revision' => 1, 'reason' => 'Dukungan tidak menulis'])->assertForbidden();
        $this->post('/tenant/subscriptions/'.(string) Str::ulid().'/status', [])->assertForbidden();
        $this->post('/tenant/customers/'.(string) Str::ulid().'/locations', [])->assertForbidden();
        $this->post('/system/impersonation/stop')->assertRedirect();
    }

    public function test_cli_promotion_cannot_remove_last_owner_access(): void
    {
        [$operator,$owner] = $this->target();
        $this->artisan('nusacore:super-system', ['email' => $owner->email, '--confirm' => true])->assertFailed();
        $this->assertFalse($owner->fresh()->hasRole('super-system'));
        $this->assertSame(1, OperatorMembership::activeOwners($operator->id)->count());
    }
}
