<?php

namespace App\Modules\NusaNet\CustomerService\Http\Web;

use App\Core\Tables\TableExports;
use App\Modules\NusaNet\CustomerService\Application\Actions\CommitCustomerImport;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageCustomer;
use App\Modules\NusaNet\CustomerService\Application\Queries\CustomerCsv;
use App\Modules\NusaNet\CustomerService\Application\Queries\CustomersTable;
use App\Modules\NusaNet\CustomerService\Application\Queries\SubscriptionData;
use App\Modules\NusaNet\CustomerService\Domain\CustomerAccessSummary;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\ServiceLocation;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CustomerController
{
    private function context()
    {
        return app(RequestOperatorContext::class)->current;
    }

    private function shared(): array
    {
        return ['operator' => Operator::findOrFail($this->context()->operatorId)->only('id', 'name', 'code')];
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', [Customer::class, $this->context()]);

        return Inertia::render('NusaNet/Customers/Index', [...$this->shared(), 'tableExport' => $request->filled('export') ? app(TableExports::class)->status($request->user(), $request->input('export'), 'tenant.customers.'.app(RequestOperatorContext::class)->current->operatorId) : null, 'table' => app(CustomersTable::class)->for($request)]);
    }

    public function show(Request $request, string $customer)
    {
        Gate::authorize('viewAny', [Customer::class, $this->context()]);
        $model = Customer::where('operator_id', $this->context()->operatorId)->findOrFail($customer);

        Gate::authorize('tenant.locations.view');
        $locations = ServiceLocation::where('operator_id', $this->context()->operatorId)->where('customer_id', $model->id)->orderBy('created_at')->orderBy('id')->get(['id', 'address', 'notes', 'revision']);

        $services = app(SubscriptionData::class);

        return Inertia::render('NusaNet/Customers/Show', [...$this->shared(), 'customer' => $model->only('id', 'customer_number', 'name', 'phone', 'notes', 'status', 'revision'), 'locations' => $locations,
            'customerAccess' => app()->bound(CustomerAccessSummary::class)
                ? app(CustomerAccessSummary::class)->forCustomer($request->user(), $this->context(), $model->id) : null,
            'subscriptions' => $services->forCustomer($request->user(), $this->context(), $model),
            'subscriptionOptions' => Gate::allows('tenant.subscriptions.create') && $model->status === 'ACTIVE' ? $services->options($request->user(), $this->context(), $model->id) : null]);
    }

    private function mutate(Request $request, \Closure $callback)
    {
        try {
            return $callback($request->except('_token', '_method'));
        } catch (ValidationException $exception) {
            $request->replace([]);
            throw $exception;
        }
    }

    public function store(Request $request, ManageCustomer $action)
    {
        $customer = $this->mutate($request, fn ($input) => $action->create($request->user(), $this->context(), $input));

        return to_route('tenant.customers.show', $customer->id, 303);
    }

    public function update(Request $request, string $customer, ManageCustomer $action)
    {
        $this->mutate($request, fn ($input) => $action->update($request->user(), $this->context(), $customer, $input));

        return to_route('tenant.customers.show', $customer, 303);
    }

    public function destroy(Request $request, string $customer, ManageCustomer $action)
    {
        $this->mutate($request, fn ($input) => $action->delete($request->user(), $this->context(), $customer, $input));

        return to_route('tenant.customers.index', [], 303);
    }

    public function import()
    {
        Gate::authorize('import', [Customer::class, $this->context()]);

        return Inertia::render('NusaNet/Customers/Import', [...$this->shared(), 'preview' => null, 'result' => null]);
    }

    public function template()
    {
        Gate::authorize('import', [Customer::class, $this->context()]);

        return response("number,name,phone,notes,status,package_code\r\nPLG-CONTOH,Nama Contoh,081234567890,Contoh lokal,ACTIVE,\r\n", 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="format-pelanggan.csv"', 'Cache-Control' => 'private, no-store']);
    }

    public function preview(Request $request, CustomerCsv $csv)
    {
        Gate::authorize('import', [Customer::class, $this->context()]);
        $request->validate(['file' => 'required|file|max:1024']);
        $preview = $this->mutate($request, fn () => $csv->preview($request->user(), $this->context(), file_get_contents($request->file('file')->getRealPath())));

        return response()->json($preview)->header('Cache-Control', 'private, no-store');
    }

    public function commit(Request $request, CommitCustomerImport $action)
    {
        $result = $this->mutate($request, fn ($input) => $action->execute($request->user(), $this->context(), $input));

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }
}
