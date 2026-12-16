<?php

namespace Tests\Feature;

use App\Modules\NusaNet\OperatorManagement\Application\Actions\ManageOperatorMembership;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AccessControl\Application\Actions\AssignUserRoles;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AccessControl\Application\Queries\AccessData;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Application\Actions\MutateUser;
use App\Modules\System\UserManagement\Application\Queries\UserData;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OperatorMembershipTest extends TestCase
{
    use DatabaseTransactions;

    private function member(Operator $op, string $role = 'owner'): array
    {
        $user = User::factory()->create();
        $m = OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $user->id, 'role_key' => $role, 'status' => 'ACTIVE']);

        return [$user, $m];
    }

    public function test_fixed_role_matrix_and_cross_operator_id_are_enforced(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        foreach (['owner', 'admin', 'cashier', 'network-admin'] as $role) {
            [$actor] = $this->member($op, $role);
            $ctx = app(ResolveOperatorContext::class)->resolve($actor, $op->id);
            $target = User::factory()->create();
            $input = ['mode' => 'existing', 'email' => $target->email, 'role' => 'cashier'];
            try {
                $m = app(ManageOperatorMembership::class)->create($actor, $ctx, $input);
                $this->assertContains($role, ['owner', 'admin']);
                $this->assertSame('cashier', $m->role_key);
            } catch (AuthorizationException) {
                $this->assertContains($role, ['cashier', 'network-admin']);
            }
            $this->flushSession();
            $response = $this->actingAs($actor)->withSession(['current_operator_id' => $op->id])->get('/tenant/members');
            if (in_array($role, ['owner', 'admin'])) {
                $response->assertOk();
                $this->get('/tenant/settings')->assertOk();
            } else {
                $response->assertForbidden();
                $this->get('/tenant/settings')->assertForbidden();
            }
        }
    }

    public function test_last_owner_and_stale_version_cannot_be_removed_and_foreign_membership_is_not_found(): void
    {
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        [$owner,$m] = $this->member($op);
        $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
        $a = app(ManageOperatorMembership::class);
        try {
            $a->update($owner, $ctx, $m->id, ['role' => 'admin', 'status' => 'ACTIVE', 'version' => $a->version($m)]);
            $this->fail('Owner terakhir');
        } catch (ValidationException) {
        }
        [$second,$secondM] = $this->member($op);
        $version = $a->version($m);
        $a->update($owner, $ctx, $secondM->id, ['role' => 'admin', 'status' => 'ACTIVE', 'version' => $a->version($secondM)]);
        try {
            $a->update($owner, $ctx, $secondM->id, ['role' => 'cashier', 'status' => 'ACTIVE', 'version' => str_repeat('0', 64)]);
            $this->fail('Versi lama');
        } catch (ValidationException) {
        }
        $other = Operator::factory()->create(['status' => 'ACTIVE']);
        [$foreign,$foreignM] = $this->member($other);
        try {
            $a->update($owner, $ctx, $foreignM->id, ['role' => 'admin', 'status' => 'ACTIVE', 'version' => $a->version($foreignM)]);
            $this->fail('Lintas operator');
        } catch (ModelNotFoundException) {
        }
        $this->assertSame('owner', $m->fresh()->role_key);
    }

    public function test_admin_cannot_escalate_roles_or_edit_owner_and_duplicate_is_rejected(): void
    {
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        [$owner,$m] = $this->member($op);
        [$admin] = $this->member($op, 'admin');
        $ctx = app(ResolveOperatorContext::class)->resolve($admin, $op->id);
        $a = app(ManageOperatorMembership::class);
        foreach (['owner', 'admin', 'super-system'] as $role) {
            try {
                $a->create($admin, $ctx, ['mode' => 'existing', 'email' => $owner->email, 'role' => $role]);
                $this->fail('Eskalasi');
            } catch (AuthorizationException|ValidationException) {
            }
        }
        try {
            $a->update($admin, $ctx, $m->id, ['role' => 'cashier', 'status' => 'ACTIVE', 'version' => $a->version($m)]);
            $this->fail('Admin mengubah Owner');
        } catch (AuthorizationException) {
        }
        $ownerCtx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
        try {
            $a->create($owner, $ownerCtx, ['mode' => 'existing', 'email' => $owner->email, 'role' => 'owner']);
            $this->fail('Duplikat');
        } catch (ValidationException) {
        }
        $this->assertSame(2, OperatorMembership::where('operator_id', $op->id)->count());
    }

    public function test_global_account_mutation_cannot_remove_last_owner_access(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        [$owner] = $this->member($op);
        $system = User::factory()->create();
        $system->assignRole('super-system');
        $action = app(MutateUser::class);
        foreach ([['is_active' => false], ['email' => 'changed-owner@example.test']] as $input) {
            try {
                $action->execute($system, 'update', [...$input, 'version' => app(UserData::class)->version($owner)], $owner->id);
                $this->fail('Owner terakhir melalui akun global');
            } catch (ValidationException) {
            }
        }
        $role = Role::where('name', 'super-admin')->firstOrFail();
        try {
            app(AssignUserRoles::class)->execute($system, $owner->id, ['role_ids' => [$role->id], 'mode' => 'add', 'version' => app(AccessData::class)->assignmentVersion($owner)]);
            $this->fail('Owner terakhir dipindah menjadi akun pusat');
        } catch (ValidationException) {
        }
        $this->assertTrue($owner->fresh()->is_active);
        $this->assertTrue($owner->fresh()->hasVerifiedEmail());
    }

    public function test_revision_rejects_old_version_after_role_returns_to_original_value(): void
    {
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        [$owner] = $this->member($op);
        [$staff,$m] = $this->member($op, 'cashier');
        $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
        $action = app(ManageOperatorMembership::class);
        $old = $action->version($m);
        $action->update($owner, $ctx, $m->id, ['role' => 'network-admin', 'status' => 'ACTIVE', 'version' => $old]);
        $action->update($owner, $ctx, $m->id, ['role' => 'cashier', 'status' => 'ACTIVE', 'version' => $action->version($m->fresh())]);
        $this->assertSame(2, (int) $m->fresh()->revision);
        $this->expectException(ValidationException::class);
        $action->update($owner, $ctx, $m->id, ['role' => 'admin', 'status' => 'ACTIVE', 'version' => $old]);
    }

    public function test_saved_table_view_is_bound_to_operator_context(): void
    {
        $a = Operator::factory()->create(['status' => 'ACTIVE']);
        $b = Operator::factory()->create(['status' => 'ACTIVE']);
        [$owner] = $this->member($a);
        $this->actingAs($owner)->withSession(['current_operator_id' => $a->id])->post('/account/tables/tenant.members.'.$b->id.'/views', ['name' => 'Palsu', 'is_default' => false, 'definition' => []])->assertForbidden();
        $this->assertSame(0, DB::table('saved_table_views')->where('owner_user_id', $owner->id)->count());
    }

    public function test_new_staff_requires_activation_and_platform_account_cannot_be_attached(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        [$owner] = $this->member($op);
        $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
        $action = app(ManageOperatorMembership::class);
        $m = $action->create($owner, $ctx, ['mode' => 'new', 'email' => 'new-staff@example.test', 'name' => 'Staf Baru', 'password' => 'Staf-Baru#2026', 'role' => 'cashier']);
        $this->assertSame('PENDING_ACTIVATION', $m->status);
        $this->assertTrue($m->user->needsEmailVerification());
        $this->assertSame(0, $m->user->roles()->count());
        $system = User::factory()->create();
        $system->assignRole('super-system');
        try {
            $action->create($owner, $ctx, ['mode' => 'existing', 'email' => $system->email, 'role' => 'owner']);
            $this->fail('Akun pusat');
        } catch (ValidationException) {
        }
        $this->assertFalse(OperatorMembership::where('user_id', $system->id)->exists());
    }

    public function test_membership_audit_failure_rolls_back_and_suspension_only_affects_one_operator(): void
    {
        $a = Operator::factory()->create(['status' => 'ACTIVE']);
        $b = Operator::factory()->create(['status' => 'ACTIVE']);
        [$owner] = $this->member($a);
        [$staff,$m] = $this->member($a, 'cashier');
        OperatorMembership::create(['operator_id' => $b->id, 'user_id' => $staff->id, 'role_key' => 'cashier', 'status' => 'ACTIVE']);
        $ctx = app(ResolveOperatorContext::class)->resolve($owner, $a->id);
        $action = app(ManageOperatorMembership::class);
        $action->update($owner, $ctx, $m->id, ['role' => 'cashier', 'status' => 'SUSPENDED', 'version' => $action->version($m)]);
        $this->assertSame('cashier', app(ResolveOperatorContext::class)->resolve($staff, $b->id)->roleKey);
        $this->assertTrue($staff->fresh()->is_active);
        $this->mock(RecordAudit::class)->shouldReceive('execute')->andThrow(new \RuntimeException('Audit uji gagal'));
        try {
            $action->update($owner, $ctx, $m->id, ['role' => 'network-admin', 'status' => 'SUSPENDED', 'version' => $action->version($m->fresh())]);
            $this->fail('Audit wajib');
        } catch (\RuntimeException) {
        }
        $this->assertSame('cashier',$m->fresh()->role_key);
    }
}
