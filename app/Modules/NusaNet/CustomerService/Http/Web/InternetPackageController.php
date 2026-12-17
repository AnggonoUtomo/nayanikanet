<?php

namespace App\Modules\NusaNet\CustomerService\Http\Web;

use App\Modules\NusaNet\CustomerService\Application\Actions\ManageInternetPackage;
use App\Modules\NusaNet\CustomerService\Application\Queries\PackagesTable;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\InternetPackage;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class InternetPackageController
{
    public function index(Request $request)
    {
        $ctx = app(RequestOperatorContext::class)->current;
        Gate::authorize('viewAny', [InternetPackage::class, $ctx]);

        return Inertia::render('NusaNet/Packages/Index', ['operator' => Operator::findOrFail($ctx->operatorId)->only('id', 'name', 'code'), 'table' => app(PackagesTable::class)->for($request)]);
    }

    public function store(Request $request, ManageInternetPackage $action)
    {
        return $this->mutate($request, fn ($input) => $action->create($request->user(), app(RequestOperatorContext::class)->current, $input));
    }

    public function update(Request $request, string $package, ManageInternetPackage $action)
    {
        return $this->mutate($request, fn ($input) => $action->update($request->user(), app(RequestOperatorContext::class)->current, $package, $input));
    }

    private function mutate(Request $request, \Closure $callback)
    {
        try {
            $callback($request->except('_token', '_method'));
        } catch (ValidationException $e) {
            $request->replace([]);
            throw $e;
        }

        return to_route('tenant.packages.index', [], 303);
    }
}
