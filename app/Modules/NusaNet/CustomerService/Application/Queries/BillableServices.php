<?php

namespace App\Modules\NusaNet\CustomerService\Application\Queries;

use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class BillableServices
{
    public function for(User $actor, OperatorContext $ctx, string $period): array
    {
        app(ResolveOperatorContext::class)->authorize($actor, $ctx);
        abort_unless(in_array($ctx->roleKey, ['owner', 'admin', 'cashier'], true), 403);

        return app(SubscriptionData::class)->query($ctx)->where('subscriptions.status', 'ACTIVE')->where('c.status', 'ACTIVE')->whereNull('c.deleted_at')->where('subscriptions.billing_start_at', '<=', $period)->orderBy('subscriptions.id')->get()->map(fn ($s) => $s->only('id', 'customer_id', 'customer_name', 'customer_number', 'location_address', 'package_code', 'package_name', 'speed_label', 'monthly_price'))->all();
    }
}
