<?php

namespace App\Modules\NusaNet\LocalConnector\Policies;

use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class ConnectorJobPolicy
{
    public const ABILITIES = ['tenant.connector-jobs.view' => 'viewAny', 'tenant.connector-jobs.create' => 'create', 'tenant.connector-jobs.cancel' => 'cancel', 'tenant.connector-jobs.export' => 'export'];

    public function viewAny(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;

        return $ctx ? in_array($ctx->roleKey, ['owner', 'network-admin'], true) && app(ConnectorPolicy::class)->tenantView($actor, $ctx) : app(ConnectorPolicy::class)->platformView($actor);
    }

    public function create(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;

        return ! app(ImpersonationContext::class)->session && ($ctx ? $ctx->roleKey === 'network-admin' && $this->viewAny($actor, $ctx) : app(ConnectorPolicy::class)->platformDiagnose($actor));
    }

    public function cancel(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->create($actor, $ctx);
    }

    public function export(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;

        return ! app(ImpersonationContext::class)->session && ($ctx ? $this->viewAny($actor, $ctx) : app(ConnectorPolicy::class)->platformDiagnose($actor));
    }
}
