<?php

namespace App\Modules\NusaNet\LocalConnector\Policies;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class ConnectorPolicy
{
    public const ABILITIES = ['tenant.connectors.view' => 'tenantView', 'tenant.connectors.pair' => 'tenantPair', 'tenant.connectors.revoke' => 'tenantRevoke', 'tenant.connectors.download' => 'tenantDownload', 'platform.connectors.view' => 'platformView', 'platform.connectors.issue' => 'platformIssue', 'platform.connectors.revoke' => 'platformRevoke', 'platform.connectors.download' => 'platformDownload', 'platform.connectors.diagnose' => 'platformDiagnose'];

    public function platformDiagnose(User $actor): bool
    {
        return $this->platform($actor, 'diagnose');
    }

    public function tenantView(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;
        if (! $ctx || ! in_array($ctx->roleKey, ['owner', 'admin', 'network-admin'], true) || ! app(ModuleAvailability::class)->active('nusanet.local-connector')) {
            return false;
        }
        try {
            app(ResolveOperatorContext::class)->authorize($actor, $ctx);

            return true;
        } catch (AuthorizationException) {
            return false;
        }
    }

    public function tenantPair(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;

        return $ctx && in_array($ctx->roleKey, ['owner', 'network-admin'], true) && ! app(ImpersonationContext::class)->session && $this->tenantView($actor, $ctx);
    }

    public function tenantRevoke(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->tenantPair($actor, $ctx);
    }

    public function tenantDownload(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->tenantPair($actor, $ctx);
    }

    public function platformView(User $actor): bool
    {
        return $this->platform($actor, 'view');
    }

    public function platformIssue(User $actor): bool
    {
        return $this->platform($actor, 'issue');
    }

    public function platformDownload(User $actor): bool
    {
        return $this->platform($actor, 'download');
    }

    public function platformRevoke(User $actor): bool
    {
        return $this->platform($actor, 'revoke');
    }

    private function platform(User $actor, string $ability): bool
    {
        $fresh = User::find($actor->id);

        return $fresh?->is_active && ! $fresh->needsEmailVerification() && $fresh->hasAnyRole(['super-system', 'super-admin']) && ! app(ImpersonationContext::class)->session && app(ModuleAvailability::class)->active('nusanet.local-connector') && $fresh->getAllPermissions()->contains('name', 'platform.connectors.'.$ability);
    }

    public function viewAny(User $actor): bool
    {
        return $this->platformView($actor) || $this->tenantView($actor);
    }
}
