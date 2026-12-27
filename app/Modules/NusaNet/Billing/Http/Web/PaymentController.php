<?php

namespace App\Modules\NusaNet\Billing\Http\Web;

use App\Core\Tables\TableExports;
use App\Modules\NusaNet\Billing\Application\Actions\ManagePayments;
use App\Modules\NusaNet\Billing\Application\Queries\PaymentData;
use App\Modules\NusaNet\Billing\Application\Queries\PaymentsTable;
use App\Modules\NusaNet\Billing\Infrastructure\PaymentProofs;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Payment;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PaymentController
{
    private function ctx()
    {
        return app(RequestOperatorContext::class)->current;
    }

    private function find(string $id, string $ability = 'viewAny'): Payment
    {
        Gate::authorize($ability, [Payment::class, $this->ctx()]);

        return Payment::where('operator_id', $this->ctx()->operatorId)->findOrFail($id);
    }

    public function index(Request $request, PaymentsTable $table)
    {
        Gate::authorize('viewAny', [Payment::class, $this->ctx()]);

        return Inertia::render('NusaNet/Payments/Index', ['tableExport' => $request->filled('export') ? app(TableExports::class)->status($request->user(), $request->input('export'), 'tenant.payments.'.app(RequestOperatorContext::class)->current->operatorId) : null, 'table' => $table->for($request)]);
    }

    public function show(Request $request, string $payment, PaymentData $data)
    {
        return Inertia::render('NusaNet/Payments/Show', ['payment' => $data->present($request->user(), $this->ctx(), $this->find($payment))]);
    }

    public function store(Request $request, string $invoice, ManagePayments $action)
    {
        try {
            $payment = $action->confirm($request->user(), $this->ctx(), $invoice, $request->except('_token'));
        } catch (ValidationException $e) {
            $request->replace([]);
            throw $e;
        }

        return to_route('tenant.payments.show', $payment->id, 303);
    }

    public function void(Request $request, string $payment, ManagePayments $action)
    {
        try {
            $action->void($request->user(), $this->ctx(), $payment, $request->except('_token'));
        } catch (ValidationException $e) {
            $request->replace([]);
            throw $e;
        }

        return to_route('tenant.payments.show', $payment, 303);
    }

    public function proof(string $payment, PaymentProofs $proofs)
    {
        $model = $this->find($payment, 'proof');
        abort_unless($model->proof_path, 404);

        return $proofs->download($model->operator_id, $model->id, $model->proof_path, $model->proof_mime);
    }

    public function receipt(Request $request, string $payment, PaymentData $data)
    {
        $model = $this->find($payment, 'receipt');
        abort_unless($model->status === 'CONFIRMED', 409, 'Pembayaran telah dibatalkan; kuitansi baru tidak dapat diterbitkan.');
        $dto = $data->present($request->user(), $this->ctx(), $model);
        if ($request->boolean('download')) {
            return response()->view('billing.receipt', ['payment' => $dto])->header('Content-Disposition', 'attachment; filename="kuitansi-'.$model->id.'.html"')->header('Cache-Control', 'private, no-store')->header('X-Content-Type-Options', 'nosniff');
        }

        return Inertia::render('NusaNet/Payments/Receipt', ['payment' => $dto]);
    }
}
