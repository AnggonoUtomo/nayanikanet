<?php

namespace App\Modules\NusaNet\CustomerService\Http\Web;

use App\Modules\NusaNet\CustomerService\Application\Actions\ManageSubscription;
use App\Modules\NusaNet\CustomerService\Application\Queries\SubscriptionData;
use App\Modules\NusaNet\CustomerService\Application\Queries\SubscriptionsTable;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Subscription;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SubscriptionController
{
    private function context()
    {
        return app(RequestOperatorContext::class)->current;
    }

    private function operator(): array
    {
        return Operator::findOrFail($this->context()->operatorId)->only('id', 'name', 'code');
    }

    public function index(Request $request, SubscriptionsTable $table)
    {
        Gate::authorize('viewAny', [Subscription::class, $this->context()]);

        return Inertia::render('NusaNet/Subscriptions/Index', ['operator' => $this->operator(), 'table' => $table->for($request)]);
    }

    public function show(Request $request, string $subscription, SubscriptionData $data)
    {
        Gate::authorize('viewAny', [Subscription::class, $this->context()]);
        $service = $data->query($this->context())->findOrFail($subscription);
        $options = Gate::allows('update', [Subscription::class, $this->context()]) && $service->status === 'PENDING' ? $data->options($request->user(), $this->context(), $service->customer_id, $service->package_id) : null;

        return Inertia::render('NusaNet/Subscriptions/Show', ['operator' => $this->operator(), 'subscription' => $data->present($request->user(), $this->context(), $service), 'options' => $options]);
    }

    public function store(Request $request, ManageSubscription $action)
    {
        return $this->mutate($request, fn ($input) => $action->create($request->user(), $this->context(), $input));
    }

    public function update(Request $request, string $subscription, ManageSubscription $action)
    {
        return $this->mutate($request, fn ($input) => $action->update($request->user(), $this->context(), $subscription, $input));
    }

    public function changeStatus(Request $request, string $subscription, ManageSubscription $action)
    {
        return $this->mutate($request, fn ($input) => $action->changeStatus($request->user(), $this->context(), $subscription, $input));
    }

    private function mutate(Request $request, \Closure $callback)
    {
        try {
            $service = $callback($request->except('_token', '_method'));
        } catch (ValidationException $e) {
            $request->replace([]);
            throw $e;
        }

        return to_route('tenant.subscriptions.show', $service->id, 303);
    }
}
