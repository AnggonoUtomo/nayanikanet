<?php

namespace App\Modules\NusaNet\CustomerService\Application\Queries;

use App\Modules\NusaNet\CustomerService\Domain\CustomerReadScope;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Subscription;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CustomerReadData
{
    public function profile(CustomerReadScope $scope): array
    {
        $customer = Customer::where('operator_id', $scope->operatorId)->findOrFail($scope->customerId);
        $operator = Operator::findOrFail($scope->operatorId);

        return ['operator' => $operator->only('id', 'code', 'name', 'timezone'),
            'customer' => $customer->only('id', 'customer_number', 'name', 'phone', 'status')];
    }

    private function query(CustomerReadScope $scope): Builder
    {
        return Subscription::where('subscriptions.operator_id', $scope->operatorId)->where('subscriptions.customer_id', $scope->customerId)
            ->join('service_locations as l', fn ($join) => $join->on('l.id', '=', 'subscriptions.location_id')->on('l.operator_id', '=', 'subscriptions.operator_id')->on('l.customer_id', '=', 'subscriptions.customer_id'))
            ->select('subscriptions.id', 'subscriptions.status', 'subscriptions.package_code', 'subscriptions.package_name', 'subscriptions.speed_label', 'subscriptions.monthly_price', 'subscriptions.billing_start_at', 'subscriptions.location_id', 'l.address as location_address');
    }

    private function present(Subscription $subscription): array
    {
        return [...$subscription->only('id', 'status', 'package_code', 'package_name', 'speed_label', 'monthly_price', 'location_id', 'location_address'),
            'billing_start_at' => $subscription->billing_start_at->toDateString()];
    }

    public function subscriptions(CustomerReadScope $scope, array $input): LengthAwarePaginator
    {
        return $this->query($scope)->when($input['status'] ?? null, fn ($q, $status) => $q->where('subscriptions.status', $status))
            ->orderByDesc('subscriptions.id')->paginate($input['per_page'], ['*'], 'page', $input['page'])->through(fn ($row) => $this->present($row));
    }

    public function subscription(CustomerReadScope $scope, string $id): array
    {
        return $this->present($this->query($scope)->where('subscriptions.id', $id)->firstOrFail());
    }
}
