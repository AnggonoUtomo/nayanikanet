<?php

namespace Tests\Feature;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\Billing\Policies\BillingReportPolicy;
use App\Modules\NusaNet\Billing\Policies\InvoicePolicy;
use App\Modules\NusaNet\Billing\Policies\PaymentPolicy;
use App\Modules\NusaNet\CustomerAccess\Policies\CustomerAccessPolicy;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageCustomer;
use App\Modules\NusaNet\CustomerService\Policies\CustomerPolicy;
use App\Modules\NusaNet\CustomerService\Policies\SubscriptionPolicy;
use App\Modules\NusaNet\LocalConnector\Policies\ConnectorJobPolicy;
use App\Modules\NusaNet\LocalConnector\Policies\ConnectorPolicy;
use App\Modules\NusaNet\NetworkConnection\Policies\ConnectionPolicy;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\OperatorManagement\Policies\OperatorMembershipPolicy;
use App\Modules\NusaNet\OperatorManagement\Policies\OperatorSettingsPolicy;
use App\Modules\NusaNet\RouterOperations\Policies\RouterPolicy;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SuperSystemOperatorAccessTest extends TestCase
{
    use DatabaseTransactions;

    private function system(): User
    {
        app(SyncPermissionRegistry::class)->execute();
        $actor = User::factory()->create();
        $actor->assignRole('super-system');

        return $actor;
    }

    public function test_all_registered_permissions_and_tenant_navigation_are_visible_before_selecting_an_operator(): void
    {
        $actor = $this->system();
        $permissions = array_keys(app(PermissionRegistry::class)->definitions());
        sort($permissions);
        $this->actingAs($actor)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', $permissions)
            ->where('ui.navigation', function ($items) {
                $visible = collect($items)->pluck('route')->all();
                $modules = app(ModuleAvailability::class);
                foreach ($modules->manifests() as $key => $manifest) {
                    if ($modules->active($key)) {
                        foreach ($manifest['navigation'] as $item) {
                            if (Route::has($item['route'])) {
                                $this->assertContains($item['route'], $visible);
                            }
                        }
                    }
                }

                return true;
            }));
        $this->get('/tenant/subscriptions')->assertRedirect(route('tenant.select'));
        $this->post('/tenant/customers', [])->assertForbidden();
    }

    public function test_selecting_an_operator_returns_to_the_requested_page_and_records_the_real_actor_without_membership(): void
    {
        $actor = $this->system();
        $operator = Operator::factory()->create(['status' => 'ACTIVE']);
        Operator::factory()->create(['status' => 'SUSPENDED']);
        $this->actingAs($actor)->get('/tenant/subscriptions')->assertRedirect(route('tenant.select'));
        $this->get('/tenant/select')->assertInertia(fn (Assert $page) => $page
            ->where('systemAccess', true)->has('memberships', Operator::where('status', 'ACTIVE')->count())
            ->where('memberships', fn ($items) => collect($items)->pluck('operator_id')->contains($operator->id)));
        $this->post('/tenant/context', ['operator_id' => $operator->id])->assertRedirect(route('tenant.subscriptions.index'));
        $this->get('/tenant/subscriptions')->assertOk();
        $this->assertSame(0, OperatorMembership::where('user_id', $actor->id)->count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'operator.context.selected', 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id, 'subject_id' => $operator->id]);
    }

    public function test_super_system_can_open_every_tenant_workspace_and_use_the_union_of_tenant_role_permissions(): void
    {
        $actor = $this->system();
        $operator = Operator::factory()->create(['status' => 'ACTIVE']);
        $context = app(ResolveOperatorContext::class)->resolve($actor, $operator->id);
        $this->assertSame('super-system', $context->roleKey);
        $policies = [
            CustomerPolicy::class => ['viewAny', 'create', 'update', 'delete', 'import'],
            SubscriptionPolicy::class => ['viewAny', 'viewSensitive', 'create', 'update', 'changeStatus'],
            InvoicePolicy::class => ['viewAny', 'generate', 'publish', 'void'],
            PaymentPolicy::class => ['viewAny', 'create', 'void', 'receipt', 'proof'],
            BillingReportPolicy::class => ['viewAny', 'download', 'eligibility'],
            OperatorMembershipPolicy::class => ['viewAny', 'manage'],
            OperatorSettingsPolicy::class => ['viewAny', 'update', 'updatePaymentMethods'],
            ConnectionPolicy::class => ['tenantView', 'tenantCreate', 'tenantUpdate', 'tenantSubmit'],
            ConnectorPolicy::class => ['tenantView', 'tenantPair', 'tenantRevoke', 'tenantDownload'],
            ConnectorJobPolicy::class => ['viewAny', 'create', 'cancel', 'export'],
            RouterPolicy::class => ['viewAny', 'create', 'inspect', 'discover'],
            CustomerAccessPolicy::class => ['view', 'manage'],
        ];
        foreach ($policies as $policy => $abilities) {
            foreach ($abilities as $ability) {
                $this->assertTrue(app($policy)->{$ability}($actor, $context), $policy.'::'.$ability);
            }
        }
        $this->actingAs($actor)->withSession(['current_operator_id' => $operator->id]);
        foreach (['/tenant', '/tenant/customers', '/tenant/packages', '/tenant/subscriptions', '/tenant/invoices', '/tenant/payments', '/tenant/billing-report', '/tenant/settings', '/tenant/members', '/tenant/network-connections', '/tenant/connectors', '/tenant/connector-jobs', '/tenant/routers'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_super_system_business_changes_are_persisted_only_in_the_selected_operator(): void
    {
        $actor = $this->system();
        $first = Operator::factory()->create(['status' => 'ACTIVE']);
        $second = Operator::factory()->create(['status' => 'ACTIVE']);
        $context = app(ResolveOperatorContext::class)->resolve($actor, $first->id);
        $customer = app(ManageCustomer::class)->create($actor, $context, ['number' => 'SS-001', 'name' => 'Pelanggan pengujian', 'phone' => '081234567890', 'status' => 'ACTIVE']);
        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'operator_id' => $first->id]);
        $this->actingAs($actor)->withSession(['current_operator_id' => $second->id])->get('/tenant/customers/'.$customer->id)->assertNotFound();
        $this->post('/tenant/context', ['operator_id' => $first->id])->assertRedirect();
        $this->get('/tenant/customers/'.$customer->id)->assertOk();
    }

    public function test_role_revocation_and_forged_privileged_context_do_not_keep_super_system_access(): void
    {
        $actor = $this->system();
        $operator = Operator::factory()->create(['status' => 'ACTIVE']);
        $context = app(ResolveOperatorContext::class)->resolve($actor, $operator->id);
        $actor->removeRole('super-system');
        $this->assertFalse(app(CustomerPolicy::class)->viewAny($actor, $context));
        OperatorMembership::create(['operator_id' => $operator->id, 'user_id' => $actor->id, 'role_key' => 'cashier', 'status' => 'ACTIVE']);
        $forged = new OperatorContext($operator->id, $actor->id, 'super-system');
        $this->assertFalse(app(CustomerPolicy::class)->viewAny($actor, $forged));
        $this->actingAs($actor)->withSession(['current_operator_id' => $operator->id])->get('/tenant/customers')->assertForbidden();
    }

    public function test_a_granted_permission_does_not_render_links_when_the_effective_tenant_policy_denies_access(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        $actor = User::factory()->create();
        $operator = Operator::factory()->create(['status' => 'ACTIVE']);
        OperatorMembership::create(['operator_id' => $operator->id, 'user_id' => $actor->id, 'role_key' => 'cashier', 'status' => 'ACTIVE']);
        $actor->givePermissionTo(['tenant.subscriptions.view', 'tenant.subscriptions.create', 'tenant.customers.view', 'platform.operators.view', 'platform.connectors.view', 'platform.network-connections.view']);
        $this->actingAs($actor)->withSession(['current_operator_id' => $operator->id])->get('/tenant')->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', fn ($permissions) => ! collect($permissions)->contains('tenant.subscriptions.view') && ! collect($permissions)->contains('tenant.subscriptions.create') && ! collect($permissions)->contains('tenant.customers.view') && ! collect($permissions)->contains('platform.operators.view') && ! collect($permissions)->contains('platform.connectors.view') && ! collect($permissions)->contains('platform.network-connections.view'))
            ->where('ui.navigation', fn ($items) => ! collect($items)->pluck('route')->contains('tenant.subscriptions.index') && ! collect($items)->pluck('route')->contains('platform.connectors.index')));
        $this->get('/tenant/subscriptions')->assertForbidden();
        foreach (['/platform/operators', '/platform/connectors', '/platform/network-connections'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }
}
