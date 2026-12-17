<?php

namespace App\Modules\NusaNet\Billing\Policies;

use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class PaymentPolicy
{
    public const PERMISSIONS = ['tenant.payments.view', 'tenant.payments.create', 'tenant.payments.void', 'tenant.payments.receipt', 'tenant.payments.proof'];

    public function viewAny(User $actor, ?OperatorContext $ctx = null): bool
    {
        return app(InvoicePolicy::class)->viewAny($actor, $ctx);
    }

    public function create(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;

        return $ctx && in_array($ctx->roleKey, ['owner', 'cashier'], true) && ! app(ImpersonationContext::class)->session && $this->viewAny($actor, $ctx);
    }

    public function void(User $actor, ?OperatorContext $ctx = null): bool
    {
        $ctx ??= app(RequestOperatorContext::class)->current;

        return $ctx?->roleKey === 'owner' && $this->create($actor, $ctx);
    }

    public function receipt(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->viewAny($actor, $ctx);
    }

    public function proof(User $actor, ?OperatorContext $ctx = null): bool
    {
        return $this->viewAny($actor, $ctx);
    }
}
