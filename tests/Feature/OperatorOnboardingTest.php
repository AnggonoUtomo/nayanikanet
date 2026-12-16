<?php

namespace Tests\Feature;

use App\Modules\NusaNet\OperatorManagement\Application\Actions\ChangeOperatorStatus;
use App\Modules\NusaNet\OperatorManagement\Application\Actions\CreateOperator;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class OperatorOnboardingTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        app(SyncPermissionRegistry::class)->execute();
        $actor = User::factory()->create();
        $actor->assignRole('super-admin');

        return $actor;
    }

    private function create(User $actor): Operator
    {
        return app(CreateOperator::class)->execute($actor, ['code' => 'uji-'.substr((string) Str::ulid(), -8), 'name' => 'Operator Uji', 'timezone' => 'Asia/Jakarta', 'owner_name' => 'Pemilik Uji', 'owner_email' => strtolower((string) Str::ulid()).'@example.test', 'password' => 'Uji-Operator#2026']);
    }

    public function test_owner_verification_activates_onboarding_once_and_context_requires_actual_membership(): void
    {
        $admin = $this->admin();
        $op = $this->create($admin);
        $member = OperatorMembership::where('operator_id', $op->id)->sole();
        $user = User::findOrFail($member->user_id);
        $this->assertSame('PENDING_ACTIVATION', $op->status);
        $this->assertTrue($user->needsEmailVerification());
        $this->assertSame(0, $user->roles()->count());
        $user->markEmailAsVerified();
        event(new Verified($user));
        event(new Verified($user));
        $this->assertSame('ACTIVE', $op->fresh()->status);
        $this->assertSame('ACTIVE', $member->fresh()->status);
        $this->assertSame('owner', app(ResolveOperatorContext::class)->resolve($user, $op->id)->roleKey);
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'operator.activated')->where('subject_id', $op->id)->count());
        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('tenant.select'));
        $this->withSession(['current_operator_id' => $op->id])->get('/tenant')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->where('ui.navigation', fn ($items) => collect($items)->contains('route', 'tenant.settings.index')));
        $this->flushSession();
        $this->actingAs($admin)->withSession(['current_operator_id' => $op->id])->get('/tenant')->assertForbidden();
    }

    public function test_lifecycle_version_owner_and_terminal_closure_are_enforced_without_deletion(): void
    {
        $admin = $this->admin();
        $op = $this->create($admin);
        $action = app(ChangeOperatorStatus::class);
        try {
            $action->execute($admin, $op->id, ['status' => 'ACTIVE', 'reason' => 'Aktifkan', 'version' => $action->version($op)]);
            $this->fail('Owner belum aktif');
        } catch (ValidationException) {
        }
        $member = OperatorMembership::where('operator_id', $op->id)->sole();
        $user = User::findOrFail($member->user_id);
        $user->markEmailAsVerified();
        event(new Verified($user));
        $op->refresh();
        $old = $action->version($op);
        $action->execute($admin, $op->id, ['status' => 'SUSPENDED', 'reason' => 'Peninjauan operator', 'version' => $old]);
        $this->assertSame('SUSPENDED', $op->fresh()->status);
        try {
            $action->execute($admin, $op->id, ['status' => 'ACTIVE', 'reason' => 'Pulihkan', 'version' => $old]);
            $this->fail('Versi lama');
        } catch (ValidationException) {
        }
        $action->execute($admin, $op->id, ['status' => 'ACTIVE', 'reason' => 'Pulihkan akses', 'version' => $action->version($op->fresh())]);
        $action->execute($admin, $op->id, ['status' => 'CLOSED', 'reason' => 'Penutupan tanpa menghapus data', 'version' => $action->version($op->fresh())]);
        $this->assertSame('CLOSED', $op->fresh()->status);
        $this->assertTrue($member->fresh()->exists);
        try {
            $action->execute($admin, $op->id, ['status' => 'ACTIVE', 'reason' => 'Buka kembali', 'version' => $action->version($op->fresh())]);
            $this->fail('Terminal');
        } catch (ValidationException) {
        }
    }

    public function test_platform_create_rejects_unprivileged_actor(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->create(User::factory()->create());
    }

    public function test_duplicate_code_rolls_back_account_and_membership(): void
    {
        $admin = $this->admin();
        $op = $this->create($admin);
        $count = User::count();
        try {
            app(CreateOperator::class)->execute($admin, ['code' => $op->code, 'name' => 'Duplikat', 'timezone' => 'Asia/Jakarta', 'owner_name' => 'Owner', 'owner_email' => 'duplicate@example.test', 'password' => 'Uji-Operator#2026']);
            $this->fail('Kode duplikat');
        } catch (ValidationException) {
        }
        $this->assertSame($count, User::count());
        $this->assertSame(1, OperatorMembership::where('operator_id', $op->id)->count());
    }

    public function test_http_invalid_input_never_flashes_password_or_unrecognized_fields(): void
    {
        $admin = $this->admin();
        $before = User::count();
        $this->actingAs($admin)->from('/platform/operators')->post('/platform/operators', ['code' => 'INVALID !', 'password' => 'SECRET-DO-NOT-FLASH', 'token' => 'SECRET-TOKEN'])->assertRedirect()->assertSessionHasErrors();
        $this->assertSame($before, User::count());
        $this->assertEmpty(session()->get('_old_input', []));
    }
}
