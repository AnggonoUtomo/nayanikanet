<?php

namespace App\Modules\NusaNet\CustomerService\Http\Web;

use App\Modules\NusaNet\CustomerService\Application\Actions\ManageServiceLocation;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ServiceLocationController
{
    public function store(Request $request, string $customer, ManageServiceLocation $action)
    {
        return $this->mutate($request, $customer, fn ($input) => $action->create($request->user(), app(RequestOperatorContext::class)->current, $customer, $input));
    }

    public function update(Request $request, string $customer, string $location, ManageServiceLocation $action)
    {
        return $this->mutate($request, $customer, fn ($input) => $action->update($request->user(), app(RequestOperatorContext::class)->current, $customer, $location, $input));
    }

    public function destroy(Request $request, string $customer, string $location, ManageServiceLocation $action)
    {
        return $this->mutate($request, $customer, fn ($input) => $action->delete($request->user(), app(RequestOperatorContext::class)->current, $customer, $location, $input));
    }

    private function mutate(Request $request, string $customer, \Closure $callback)
    {
        try {
            $callback($request->except('_token', '_method'));
        } catch (ValidationException $e) {
            $request->replace([]);
            throw $e;
        }

        return to_route('tenant.customers.show', $customer, 303);
    }
}
