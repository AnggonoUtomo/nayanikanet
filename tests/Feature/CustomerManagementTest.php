<?php

namespace Tests\Feature;

use App\Modules\NusaNet\CustomerService\Application\Actions\ManageCustomer;
use App\Modules\NusaNet\CustomerService\Application\Queries\CustomerReferences;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use DatabaseTransactions;

    private function member(string $role = 'owner', ?Operator $operator = null): array
    {
        $operator ??= Operator::factory()->create(['status' => 'ACTIVE']);
        $user = User::factory()->create();
        OperatorMembership::create(['operator_id' => $operator->id, 'user_id' => $user->id, 'role_key' => $role, 'status' => 'ACTIVE']);

        return [$user, app(ResolveOperatorContext::class)->resolve($user, $operator->id)];
    }

    private function input(string $number = 'PLG-001'): array
    {
        return ['number' => $number, 'name' => 'Pelanggan Contoh', 'phone' => '081234567890', 'notes' => 'Contoh lokal', 'status' => 'ACTIVE'];
    }

    public function test_crud_archive_revision_and_operator_unique_number(): void
    {
        [$actor, $ctx] = $this->member();
        $action = app(ManageCustomer::class);
        $customer = $action->create($actor, $ctx, $this->input());
        $version = $customer->revision;
        $action->update($actor, $ctx, $customer->id, [...$this->input(), 'name' => 'Nama diperbarui', 'revision' => $version]);
        $this->assertSame('Nama diperbarui', $customer->fresh()->name);
        try {
            $action->update($actor, $ctx, $customer->id, [...$this->input(), 'revision' => $version]);
            $this->fail('Versi lama harus ditolak.');
        } catch (ValidationException) {
        }
        try {
            $action->create($actor, $ctx, $this->input('plg-001'));
            $this->fail('Nomor duplikat harus ditolak.');
        } catch (ValidationException) {
        }
        $action->update($actor, $ctx, $customer->id, [...$this->input(), 'status' => 'ARCHIVED', 'revision' => $customer->fresh()->revision]);
        $this->assertSame('ARCHIVED', $customer->fresh()->status);
        $action->delete($actor, $ctx, $customer->id, ['revision' => $customer->fresh()->revision, 'confirmation' => true]);
        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
        [$other, $otherCtx] = $this->member();
        $this->assertNotNull($action->create($other, $otherCtx, $this->input()));
    }

    public function test_four_roles_navigation_and_cross_operator_routes_and_action(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        [$owner, $ctx] = $this->member();
        $customer = app(ManageCustomer::class)->create($owner, $ctx, $this->input());
        foreach (['owner', 'admin', 'cashier', 'network-admin'] as $role) {
            [$actor, $actorCtx] = $this->member($role);
            $this->flushSession();
            $response = $this->actingAs($actor)->withSession(['current_operator_id' => $actorCtx->operatorId])->get('/tenant/customers');
            if (in_array($role, ['owner', 'admin'])) {
                $response->assertOk()->assertInertia(fn (Assert $page) => $page->where('table.meta.total', 0));
                $this->get('/tenant/customers/'.$customer->id)->assertNotFound();
                $this->put('/tenant/customers/'.$customer->id, [...$this->input(), 'revision' => 1])->assertNotFound();
                $this->post('/tenant/customers', [...$this->input(), 'operator_id' => $ctx->operatorId])->assertForbidden();
            } else {
                $response->assertForbidden();
                $this->post('/tenant/customers', $this->input())->assertForbidden();
            }
        }
        [$foreign, $foreignCtx] = $this->member();
        try {
            app(ManageCustomer::class)->delete($foreign, $foreignCtx, $customer->id, ['revision' => 1, 'confirmation' => true]);
            $this->fail('ID operator lain harus tidak ditemukan.');
        } catch (ModelNotFoundException) {
        }
    }

    public function test_active_service_guard_and_audit_failure_rollback(): void
    {
        [$actor, $ctx] = $this->member();
        $action = app(ManageCustomer::class);
        $customer = $action->create($actor, $ctx, $this->input());
        $this->mock(CustomerReferences::class)->shouldReceive('active')->once()->andReturn(true);
        try {
            $action->update($actor, $ctx, $customer->id, [...$this->input(), 'status' => 'ARCHIVED', 'revision' => 1]);
            $this->fail('Layanan aktif harus menghalangi arsip.');
        } catch (ValidationException) {
        }
        $this->assertSame('ACTIVE', $customer->fresh()->status);
        $this->mock(RecordAudit::class)->shouldReceive('execute')->andThrow(new \RuntimeException('Audit gagal'));
        try {
            $action->create($actor, $ctx, $this->input('PLG-002'));
            $this->fail('Audit wajib berhasil.');
        } catch (\RuntimeException) {
        }
        $this->assertSame(1, Customer::where('operator_id', $ctx->operatorId)->count());
    }

    public function test_revoked_membership_rejects_previously_resolved_context(): void
    {
        [$actor, $ctx] = $this->member();
        OperatorMembership::where('operator_id', $ctx->operatorId)->where('user_id', $actor->id)->update(['status' => 'SUSPENDED']);
        $this->expectException(AuthorizationException::class);
        app(ManageCustomer::class)->create($actor, $ctx, $this->input());
    }

    public function test_phone_must_have_enough_digits_and_notes_cannot_contain_nul(): void
    {
        [$actor, $ctx] = $this->member();
        foreach ([['phone' => '0---000'], ['notes' => "Catatan\0tidak sah"]] as $patch) {
            try {
                app(ManageCustomer::class)->create($actor, $ctx, [...$this->input(), ...$patch]);
                $this->fail('Isian tidak sah harus ditolak.');
            } catch (ValidationException) {
            }
        }
        $this->assertSame(0, Customer::where('operator_id', $ctx->operatorId)->count());
    }

    public function test_customer_saved_view_is_bound_to_current_operator(): void
    {
        [$actor, $ctx] = $this->member();
        $otherOperator = Operator::factory()->create(['status' => 'ACTIVE']);
        OperatorMembership::create(['operator_id' => $otherOperator->id, 'user_id' => $actor->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $this->actingAs($actor)->withSession(['current_operator_id' => $ctx->operatorId]);
        $this->get('/tenant/customers')->assertOk();
        $this->post('/account/tables/tenant.customers.'.$otherOperator->id.'/views', ['name' => 'Tidak sah', 'is_default' => false, 'definition' => []])->assertForbidden();
    }
}
