<?php

namespace App\Modules\NusaNet\Billing\Application\Queries;

use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Payment;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\BillingConfiguration;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class PaymentData
{
    public function present(User $actor, OperatorContext $ctx, Payment $payment): array
    {
        Gate::forUser($actor)->authorize('viewAny', [Payment::class, $ctx]);
        abort_unless($payment->operator_id === $ctx->operatorId, 404);

        return [...$payment->only('id', 'invoice_id', 'receipt_number', 'method', 'amount', 'reference', 'status', 'revision', 'void_reason', 'receipt_snapshot'), 'paid_at' => $payment->paid_at->toDateString(), 'customer_name' => $payment->receipt_snapshot['customer_name'], 'invoice_number' => $payment->receipt_snapshot['invoice_number'], 'has_proof' => $payment->proof_path !== null];
    }

    public function forInvoice(User $actor, OperatorContext $ctx, string $invoice): array
    {
        Gate::forUser($actor)->authorize('viewAny', [Payment::class, $ctx]);

        return Payment::where('operator_id', $ctx->operatorId)->where('invoice_id', $invoice)->orderBy('id')->get()->map(fn ($p) => $this->present($actor, $ctx, $p))->all();
    }

    public function options(User $actor, OperatorContext $ctx): array
    {
        Gate::forUser($actor)->authorize('create', [Payment::class, $ctx]);
        $config = app(BillingConfiguration::class)->read($actor, $ctx);
        $operator = Operator::findOrFail($ctx->operatorId);

        return ['idempotency_key' => (string) Str::uuid(), 'today' => CarbonImmutable::now($operator->timezone)->toDateString(), 'methods' => array_values($config['payment.methods'])];
    }
}
