<?php

namespace App\Modules\NusaNet\CustomerService\Application\Queries;

use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Subscription;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

class ServiceOverview
{
    public function read(User $actor, OperatorContext $ctx): array
    {
        app(ResolveOperatorContext::class)->authorize($actor, $ctx);

        return ['customers' => Customer::where('operator_id', $ctx->operatorId)->where('status', 'ACTIVE')->count(), 'subscriptions' => Subscription::where('operator_id', $ctx->operatorId)->where('status', 'ACTIVE')->count(),
            'services' => Subscription::query()->where('subscriptions.operator_id', $ctx->operatorId)->join('customers', fn ($j) => $j->on('customers.id', '=', 'subscriptions.customer_id')->on('customers.operator_id', '=', 'subscriptions.operator_id'))->orderByDesc('subscriptions.id')->limit(5)->get(['subscriptions.id', 'subscriptions.status', 'customers.name AS customer_name'])->toArray()];
    }
}
