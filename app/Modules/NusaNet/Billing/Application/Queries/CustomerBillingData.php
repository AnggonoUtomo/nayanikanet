<?php

namespace App\Modules\NusaNet\Billing\Application\Queries;

use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Payment;
use App\Modules\NusaNet\CustomerService\Domain\CustomerReadScope;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CustomerBillingData
{
    private function invoiceQuery(CustomerReadScope $scope): Builder
    {
        return Invoice::where('invoices.operator_id', $scope->operatorId)->where('invoices.customer_id', $scope->customerId)
            ->whereIn('invoices.status', ['UNPAID', 'PARTIAL', 'PAID'])->whereNotNull('invoices.published_at')
            ->select('invoices.*')->addSelect(['confirmed_paid' => Payment::selectRaw('COALESCE(SUM(amount), 0)')
            ->whereColumn('payments.operator_id', 'invoices.operator_id')->whereColumn('payments.customer_id', 'invoices.customer_id')
            ->whereColumn('payments.invoice_id', 'invoices.id')->where('payments.status', 'CONFIRMED')]);
    }

    private function presentInvoice(Invoice $invoice): array
    {
        $paid = (int) $invoice->confirmed_paid;
        abort_unless($invoice->total >= $paid && $invoice->total - $paid === $invoice->outstanding, 409);

        return [...$invoice->only('id', 'number', 'subscription_id', 'status', 'total', 'outstanding', 'timezone'), 'paid' => $paid,
            'period' => $invoice->period->format('Y-m'), 'issue_at' => $invoice->issue_at->toDateString(),
            'due_at' => $invoice->due_at->toDateString(), 'published_at' => $invoice->published_at->toIso8601String()];
    }

    public function invoices(CustomerReadScope $scope, array $input): LengthAwarePaginator
    {
        return $this->invoiceQuery($scope)->when($input['status'] ?? null, fn ($q, $status) => $q->where('invoices.status', $status))
            ->when($input['period'] ?? null, fn ($q, $period) => $q->where('invoices.period', $period.'-01'))
            ->orderByDesc('invoices.period')->orderByDesc('invoices.id')->paginate($input['per_page'], ['*'], 'page', $input['page'])->through(fn ($row) => $this->presentInvoice($row));
    }

    public function invoice(CustomerReadScope $scope, string $id): array
    {
        $invoice = $this->invoiceQuery($scope)->where('invoices.id', $id)->firstOrFail();
        $items = DB::table('invoice_items')->where('operator_id', $scope->operatorId)->where('invoice_id', $invoice->id)->orderBy('position')
            ->get(['description', 'amount'])->map(fn ($row) => ['description' => $row->description, 'amount' => (int) $row->amount])->all();

        return [...$this->presentInvoice($invoice), 'items' => $items];
    }

    private function paymentQuery(CustomerReadScope $scope): Builder
    {
        return Payment::where('payments.operator_id', $scope->operatorId)->where('payments.customer_id', $scope->customerId)->where('payments.status', 'CONFIRMED')
            ->join('invoices as i', fn ($join) => $join->on('i.id', '=', 'payments.invoice_id')->on('i.operator_id', '=', 'payments.operator_id')->on('i.customer_id', '=', 'payments.customer_id'))
            ->whereIn('i.status', ['UNPAID', 'PARTIAL', 'PAID'])->whereNotNull('i.published_at')
            ->select('payments.id', 'payments.invoice_id', 'payments.receipt_number', 'payments.method', 'payments.amount', 'payments.status', 'payments.paid_at', 'i.number as invoice_number');
    }

    private function presentPayment(Payment $payment): array
    {
        return [...$payment->only('id', 'invoice_id', 'invoice_number', 'receipt_number', 'method', 'amount', 'status'), 'paid_at' => $payment->paid_at->toDateString()];
    }

    public function payments(CustomerReadScope $scope, array $input): LengthAwarePaginator
    {
        return $this->paymentQuery($scope)->orderByDesc('payments.paid_at')->orderByDesc('payments.id')
            ->paginate($input['per_page'], ['*'], 'page', $input['page'])->through(fn ($row) => $this->presentPayment($row));
    }

    public function payment(CustomerReadScope $scope, string $id): array
    {
        return $this->presentPayment($this->paymentQuery($scope)->where('payments.id', $id)->firstOrFail());
    }
}
