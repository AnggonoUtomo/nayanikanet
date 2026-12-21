<?php

namespace Tests\Feature;

use App\Core\ApplicationShell\Application\Queries\UiAuthorization;
use App\Core\Modules\ModuleNavigation;
use App\Http\Middleware\HandleInertiaRequests;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UiAuthorizationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_super_admin_keeps_assigned_permissions_but_no_tenant_links_without_a_valid_context(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        $developer = User::factory()->create();
        $developer->assignRole('super-admin');
        $developer->givePermissionTo('tenant.subscriptions.view');
        $assigned = $developer->getAllPermissions()->pluck('name')->sort()->values()->all();
        $this->assertContains('tenant.subscriptions.view', $assigned);
        $this->assertTrue(Gate::forUser($developer)->allows('tenant.subscriptions.view'));

        $this->actingAs($developer)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', function ($permissions) {
                $this->assertContains('platform.operators.view', collect($permissions)->all());
                $this->assertFalse(collect($permissions)->contains(fn ($permission) => str_starts_with($permission, 'tenant.')));

                return true;
            })
            ->where('ui.navigation', function ($items) {
                $this->assertContains('operators.index', collect($items)->pluck('route')->all());
                $this->assertFalse(collect($items)->contains(fn ($item) => str_starts_with($item['permission'] ?? '', 'tenant.')));

                return true;
            }));
        $this->get('/tenant/subscriptions')->assertForbidden();
        $this->assertSame($assigned, $developer->fresh()->getAllPermissions()->pluck('name')->sort()->values()->all());
        $this->assertSame(['super-admin'], $developer->fresh()->getRoleNames()->all());
    }

    public function test_tenant_ui_rejects_missing_foreign_and_revoked_contexts_even_when_feature_permissions_are_assigned(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        $operator = Operator::factory()->create(['status' => 'ACTIVE']);
        $owner = User::factory()->create();
        $membership = OperatorMembership::create(['operator_id' => $operator->id, 'user_id' => $owner->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $owner->givePermissionTo('tenant.subscriptions.view');
        $state = app(RequestOperatorContext::class);
        $valid = app(ResolveOperatorContext::class)->resolve($owner, $operator->id);
        $state->current = $valid;
        $this->assertContains('tenant.subscriptions.view', app(UiAuthorization::class)->for($owner));
        $this->assertContains('tenant.subscriptions.index', collect(app(ModuleNavigation::class)->for($owner))->pluck('route')->all());

        $other = User::factory()->create();
        foreach ([null, new OperatorContext($operator->id, $other->id, 'owner')] as $context) {
            $state->current = $context;
            $this->assertNotContains('tenant.subscriptions.view', app(UiAuthorization::class)->for($owner));
            $this->assertNotContains('tenant.subscriptions.index', collect(app(ModuleNavigation::class)->for($owner))->pluck('route')->all());
        }
        $state->current = $valid;
        $membership->update(['status' => 'SUSPENDED']);
        $this->assertNotContains('tenant.subscriptions.view', app(UiAuthorization::class)->for($owner));
        $this->assertNotContains('tenant.subscriptions.index', collect(app(ModuleNavigation::class)->for($owner))->pluck('route')->all());
        $membership->update(['status' => 'ACTIVE']);
        $operator->update(['status' => 'SUSPENDED']);
        $this->assertNotContains('tenant.subscriptions.view', app(UiAuthorization::class)->for($owner));
        $this->assertNotContains('tenant.subscriptions.index', collect(app(ModuleNavigation::class)->for($owner))->pluck('route')->all());
        $state->current = null;
    }

    public function test_ui_receives_only_registered_effective_permissions_and_no_role_or_model_details(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('system.tokens.view', 'web'));
        $user->givePermissionTo(Permission::findOrCreate('unregistered.secret.read', 'web'));
        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', ['system.tokens.view'])
            ->where('auth.canManageTokens', true)->missing('auth.roles')->missing('auth.user.password')
            ->where('ui.navigation.3.permission', 'system.tokens.view'));
    }

    public function test_partial_response_refreshes_permissions_and_revocation_still_denies_direct_requests(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('system.tokens.view', 'web'));
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $user->revokePermissionTo('system.tokens.view');
        $version = app(HandleInertiaRequests::class)->version(request());
        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $version,
            'X-Inertia-Partial-Component' => 'System/Dashboard', 'X-Inertia-Partial-Data' => 'ui'])
            ->get('/dashboard')->assertOk()->assertJsonPath('props.auth.permissions', [])
            ->assertJsonPath('props.auth.canManageTokens', false);
        $this->flushHeaders();
        $this->get('/account/tokens')->assertForbidden();
        $this->post('/account/tokens', ['name' => 'Ditolak', 'abilities' => ['profile:read'], 'expires_at' => now()->addDay()->toIso8601String()])->assertForbidden();
        $this->post('/account/tables/account.notifications/exports', ['format' => 'csv'])->assertForbidden();
    }

    public function test_guest_has_no_permissions_and_inactive_or_deleted_actor_is_denied(): void
    {
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('auth.permissions', []));
        $user = User::factory()->create(['is_active' => false]);
        $user->givePermissionTo(Permission::findOrCreate('system.tokens.view', 'web'));
        $this->assertSame([], app(UiAuthorization::class)->for($user));
        $user->is_active = true;
        $user->deleted_at = now();
        $this->assertSame([], app(UiAuthorization::class)->for($user));
    }

    public function test_ui_uses_gate_decisions_instead_of_only_assigned_permission_records(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('system.tokens.view', 'web'));
        Gate::define('system.tokens.create', fn (User $actor) => $actor->id === $user->id);
        $this->assertContains('system.tokens.create', app(UiAuthorization::class)->for($user));
    }

    public function test_four_operator_roles_receive_matching_navigation_and_direct_requests_remain_protected(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        $operator = Operator::factory()->create(['status' => 'ACTIVE']);
        foreach (['owner', 'admin', 'cashier', 'network-admin'] as $role) {
            $actor = User::factory()->create();
            OperatorMembership::create(['operator_id' => $operator->id, 'user_id' => $actor->id, 'role_key' => $role, 'status' => 'ACTIVE']);
            $canManage = in_array($role, ['owner', 'admin'], true);
            $this->flushSession();
            $this->actingAs($actor)->withSession(['current_operator_id' => $operator->id])->get('/tenant')
                ->assertOk()->assertInertia(fn (Assert $page) => $page
                ->where('auth.permissions', function ($permissions) use ($canManage, $role) {
                    $permissions = collect($permissions)->all();
                    $this->assertContains('tenant.workspace.view', $permissions);
                    foreach (['tenant.members.view', 'tenant.members.manage', 'tenant.settings.view', 'tenant.settings.update'] as $permission) {
                        $this->assertSame($canManage, in_array($permission, $permissions, true), $role.': '.$permission);
                    }
                    $this->assertSame($role === 'owner', in_array('tenant.settings.update_payment_methods', $permissions, true));
                    $this->assertSame($role !== 'cashier', in_array('tenant.subscriptions.view', $permissions, true));

                    return true;
                })
                ->where('ui.navigation', function ($items) use ($canManage, $role) {
                    $routes = collect($items)->pluck('route')->all();
                    $this->assertContains('tenant.dashboard', $routes);
                    $this->assertSame($canManage, in_array('tenant.settings.index', $routes, true));
                    $this->assertSame($canManage, in_array('tenant.members.index', $routes, true));
                    $this->assertNotContains('operators.index', $routes);
                    $this->assertNotContains('users.index', $routes);
                    $this->assertSame($role !== 'cashier', in_array('tenant.subscriptions.index', $routes, true));

                    return true;
                }));
            $this->get('/tenant/subscriptions')->assertStatus($role === 'cashier' ? 403 : 200);
            if (! $canManage) {
                $this->get('/tenant/settings')->assertForbidden();
                $this->get('/tenant/members')->assertForbidden();
                $this->put('/tenant/settings', [])->assertForbidden();
            }
        }
    }
}
