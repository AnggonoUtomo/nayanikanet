<?php

namespace App\Modules\NusaNet\CustomerService\Application\Queries;

use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\InternetPackage;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\ServiceLocation;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Subscription;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class SubscriptionData
{
    public function networkOptions(User $actor, OperatorContext $ctx): array
    {
        Gate::forUser($actor)->authorize('viewAny', [Subscription::class, $ctx]);

        return $this->query($ctx)->where('c.status', 'ACTIVE')->whereNull('c.deleted_at')->whereNull('l.deleted_at')->where('subscriptions.status', '<>', 'TERMINATED')
            ->orderBy('c.name')->get()->map(fn ($s) => ['id' => $s->id, 'customer_id' => $s->customer_id, 'customer_name' => $s->customer_name, 'customer_number' => $s->customer_number, 'location_address' => $s->location_address, 'package_name' => $s->package_name, 'revision' => $s->revision])->all();
    }

    public function networkTarget(User $actor, OperatorContext $ctx, string $id, bool $lock = false): array
    {
        Gate::forUser($actor)->authorize('viewAny', [Subscription::class, $ctx]);
        $q = $this->query($ctx)->where('subscriptions.id', $id);
        $s = ($lock ? $q->lockForUpdate() : $q)->firstOrFail();

        return $this->networkSummary($s);
    }

    public function networkTargets(User $actor, OperatorContext $ctx, array $ids): array
    {
        Gate::forUser($actor)->authorize('viewAny', [Subscription::class, $ctx]);

        return $this->query($ctx)->whereIn('subscriptions.id', $ids)->get()->mapWithKeys(fn ($s) => [$s->id => $this->networkSummary($s)])->all();
    }

    private function networkSummary(Subscription $s): array
    {
        return ['id' => $s->id, 'revision' => $s->revision, 'eligible' => $s->status !== 'TERMINATED' && $s->customer_status === 'ACTIVE' && ! $s->customer_deleted_at && ! $s->location_deleted_at, 'customer_id' => $s->customer_id, 'customer_name' => $s->customer_name, 'customer_number' => $s->customer_number, 'location_address' => $s->location_address];
    }

    public function query(OperatorContext $ctx)
    {
        return Subscription::where('subscriptions.operator_id', $ctx->operatorId)
            ->join('customers as c', fn ($join) => $join->on('c.id', '=', 'subscriptions.customer_id')->on('c.operator_id', '=', 'subscriptions.operator_id'))
            ->join('service_locations as l', fn ($join) => $join->on('l.id', '=', 'subscriptions.location_id')->on('l.operator_id', '=', 'subscriptions.operator_id')->on('l.customer_id', '=', 'subscriptions.customer_id'))
            ->select('subscriptions.*', 'c.name as customer_name', 'c.customer_number', 'c.status as customer_status', 'c.deleted_at as customer_deleted_at', 'l.deleted_at as location_deleted_at', 'l.address as location_address');
    }

    public function present(User $actor, OperatorContext $ctx, Subscription $service): array
    {
        Gate::forUser($actor)->authorize('viewAny', [Subscription::class, $ctx]);
        abort_unless($service->operator_id === $ctx->operatorId, 404);
        $data = [...$service->only('id', 'customer_id', 'customer_name', 'customer_number', 'location_id', 'location_address', 'package_id', 'package_code', 'package_name', 'speed_label', 'status', 'revision'), 'number' => 'LAY-'.$service->id, 'billing_start_at' => $service->billing_start_at->format('Y-m-d'), 'transitions' => Subscription::TRANSITIONS[$service->status]];
        if (Gate::forUser($actor)->allows('viewSensitive', [Subscription::class, $ctx])) {
            $data = [...$data, ...$service->only('monthly_price', 'status_reason')];
        }

        return $data;
    }

    public function forCustomer(User $actor, OperatorContext $ctx, Customer $customer): array
    {
        Gate::forUser($actor)->authorize('viewAny', [Subscription::class, $ctx]);
        abort_unless($customer->operator_id === $ctx->operatorId, 404);

        return $this->query($ctx)->where('subscriptions.customer_id', $customer->id)->orderBy('subscriptions.id')->get()->map(fn ($service) => $this->present($actor, $ctx, $service))->all();
    }

    public function options(User $actor, OperatorContext $ctx, string $customerId, ?string $existingPackage = null): array
    {
        Gate::forUser($actor)->authorize('create', [Subscription::class, $ctx]);
        Customer::where('operator_id', $ctx->operatorId)->where('status', 'ACTIVE')->findOrFail($customerId);

        return [
            'request_key' => (string) Str::uuid(),
            'locations' => ServiceLocation::where('operator_id', $ctx->operatorId)->where('customer_id', $customerId)->orderBy('created_at')->get(['id', 'address'])->all(),
            'packages' => InternetPackage::where('operator_id', $ctx->operatorId)->where(fn ($q) => $q->where('active', true)->when($existingPackage, fn ($q) => $q->orWhere('id', $existingPackage)))->orderBy('code')->get(['id', 'code', 'name', 'speed_label', 'monthly_price', 'active'])->all(),
        ];
    }
}
