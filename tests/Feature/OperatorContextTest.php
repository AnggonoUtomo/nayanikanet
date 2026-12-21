<?php

namespace Tests\Feature;

use App\Core\Modules\ModuleNavigation;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\Contracts\OperatorAccess;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\Support\TestOperatorAccess;
use Tests\TestCase;

class OperatorContextTest extends TestCase
{
    use DatabaseTransactions;

    public function test_default_application_denies_tenant_access_including_platform_permissions(): void
    {
        $actor = User::factory()->create();
        $operator = Operator::factory()->create(['status' => 'ACTIVE']);
        $this->get('/tenant/settings')->assertRedirect('/login');
        $this->actingAs($actor)->withSession(['current_operator_id' => $operator->id])->get('/tenant/settings')->assertForbidden();
        app(SyncPermissionRegistry::class)->execute();
        $actor->assignRole('super-admin');
        $actor->givePermissionTo('tenant.settings.view');
        $this->assertTrue($actor->can('tenant.settings.view'));
        $this->get('/tenant/settings')->assertForbidden();
        $this->assertFalse(Gate::forUser($actor)->allows('viewAny', OperatorSetting::class));
        $this->assertNotContains('tenant.settings.index', array_column(app(ModuleNavigation::class)->for($actor), 'route'));
        $this->expectException(AuthorizationException::class);
        app(ResolveOperatorContext::class)->resolve($actor, $operator->id);
    }

    public function test_valid_context_is_checked_again_and_cannot_cross_actor_or_operator(): void
    {
        $actor = User::factory()->create();
        $other = User::factory()->create();
        $a = Operator::factory()->create(['status' => 'ACTIVE']);
        $b = Operator::factory()->create(['status' => 'ACTIVE']);
        $access = new TestOperatorAccess;
        $access->grants[$actor->id][$a->id] = 'owner';
        $this->app->instance(OperatorAccess::class, $access);
        $resolver = app(ResolveOperatorContext::class);
        $context = $resolver->resolve($actor, $a->id);
        $this->assertSame($a->id, $context->operatorId);
        foreach ([fn () => $resolver->resolve($actor, $b->id), fn () => $resolver->authorize($other, $context)] as $operation) {
            try {
                $operation();
                $this->fail('Akses silang harus ditolak.');
            } catch (AuthorizationException) {
                $this->assertTrue(true);
            }
        }
        $a->update(['status' => 'SUSPENDED']);
        $this->expectException(AuthorizationException::class);
        $resolver->authorize($actor, $context);
    }

    public function test_inactive_and_unverified_actor_invalid_ids_and_missing_context_are_denied(): void
    {
        $actor = User::factory()->create();
        $operator = Operator::factory()->create(['status' => 'ACTIVE']);
        $access = new TestOperatorAccess;
        $access->grants[$actor->id][$operator->id] = 'owner';
        $this->app->instance(OperatorAccess::class, $access);
        $resolver = app(ResolveOperatorContext::class);
        foreach ([null, 'bad-id', (string) Str::ulid()] as $id) {
            try {
                $resolver->resolve($actor, $id);
                $this->fail('Konteks tidak sah harus ditolak.');
            } catch (AuthorizationException) {
                $this->assertTrue(true);
            }
        }
        $actor->forceFill(['email_verification_required' => true, 'email_verified_at' => null])->save();
        try {
            $resolver->resolve($actor, $operator->id);
            $this->fail('Akun belum terverifikasi harus ditolak.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }
        $actor->forceFill(['is_active' => false])->save();
        $this->expectException(AuthorizationException::class);
        $resolver->resolve($actor, $operator->id);
    }

    public function test_request_context_starts_empty(): void
    {
        $this->assertNull(app(RequestOperatorContext::class)->current);
    }

    public function test_global_impersonation_without_tenant_proof_is_denied_even_with_a_test_grant(): void
    {
        $actor = User::factory()->create();
        $operator = Operator::factory()->create(['status' => 'ACTIVE']);
        $access = new TestOperatorAccess;
        $access->grants[$actor->id][$operator->id] = 'owner';
        $this->app->instance(OperatorAccess::class, $access);
        app(ImpersonationContext::class)->session = new ImpersonationSession;
        $this->expectException(AuthorizationException::class);
        app(ResolveOperatorContext::class)->resolve($actor, $operator->id);
    }
}
