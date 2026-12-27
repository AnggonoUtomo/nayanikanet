<?php

namespace App\Modules\NusaNet\Billing\Http\Web;

use App\Core\Tables\TableExports;
use App\Modules\NusaNet\Billing\Application\Actions\ManageInvoices;
use App\Modules\NusaNet\Billing\Application\Queries\BillingEligibility;
use App\Modules\NusaNet\Billing\Application\Queries\InvoiceData;
use App\Modules\NusaNet\Billing\Application\Queries\InvoicesTable;
use App\Modules\NusaNet\Billing\Application\Queries\PaymentData;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Payment;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class InvoiceController
{
    private function ctx()
    {
        return app(RequestOperatorContext::class)->current;
    }

    public function index(Request $request, InvoicesTable $table)
    {
        Gate::authorize('viewAny', [Invoice::class, $this->ctx()]);

        return Inertia::render('NusaNet/Invoices/Index', ['operator' => Operator::findOrFail($this->ctx()->operatorId)->only('id', 'name', 'code'), 'tableExport' => $request->filled('export') ? app(TableExports::class)->status($request->user(), $request->input('export'), 'tenant.invoices.'.app(RequestOperatorContext::class)->current->operatorId) : null, 'table' => $table->for($request), 'generation' => session('invoice_generation')]);
    }

    public function show(Request $request, string $invoice, InvoiceData $data)
    {
        Gate::authorize('viewAny', [Invoice::class, $this->ctx()]);
        $model = Invoice::where('operator_id', $this->ctx()->operatorId)->findOrFail($invoice);

        return Inertia::render('NusaNet/Invoices/Show', ['eligibility' => app(BillingEligibility::class)->one($request->user(), $this->ctx(), $model->subscription_id), 'invoice' => $data->present($request->user(), $this->ctx(), $model), 'payments' => app(PaymentData::class)->forInvoice($request->user(), $this->ctx(), $model->id), 'paymentOptions' => Gate::allows('create', [Payment::class, $this->ctx()]) && in_array($model->status, ['UNPAID', 'PARTIAL'], true) ? app(PaymentData::class)->options($request->user(), $this->ctx()) : null, 'items' => DB::table('invoice_items')->where('operator_id', $this->ctx()->operatorId)->where('invoice_id', $model->id)->orderBy('position')->get(['description', 'amount'])]);
    }

    public function preview(Request $request, ManageInvoices $action)
    {
        return response()->json($action->preview($request->user(), $this->ctx(), $request->except('_token')))->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, ManageInvoices $action)
    {
        try {
            $result = $action->generate($request->user(), $this->ctx(), $request->except('_token'));
        } catch (ValidationException $e) {
            $request->replace([]);
            throw $e;
        }

        return to_route('tenant.invoices.index', status: 303)->with('invoice_generation', $result);
    }

    public function transition(Request $request, string $invoice, ManageInvoices $action)
    {
        try {
            $action->transition($request->user(), $this->ctx(), $invoice, $request->except('_token'));
        } catch (ValidationException $e) {
            $request->replace([]);
            throw $e;
        }

        return to_route('tenant.invoices.show', $invoice, 303);
    }
}
