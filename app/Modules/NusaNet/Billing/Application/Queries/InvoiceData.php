<?php

namespace App\Modules\NusaNet\Billing\Application\Queries;

use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;

class InvoiceData
{
    public function present(User $actor, OperatorContext $ctx, Invoice $invoice): array
    {
        Gate::forUser($actor)->authorize('viewAny', [Invoice::class, $ctx]);
        abort_unless($invoice->operator_id === $ctx->operatorId, 404);

        return [...$invoice->only('id', 'number', 'customer_id', 'subscription_id', 'status', 'total', 'outstanding', 'revision', 'snapshot', 'void_reason'), 'customer_name' => $invoice->snapshot['customer_name'], 'period' => $invoice->period->format('Y-m'), 'issue_at' => $invoice->issue_at->toDateString(), 'due_at' => $invoice->due_at->toDateString(), 'grace_until' => $invoice->grace_until->toDateString(), 'timezone' => $invoice->timezone, 'overdue' => in_array($invoice->status, ['UNPAID', 'PARTIAL'], true) && $invoice->outstanding > 0 && $invoice->due_at->toDateString() < CarbonImmutable::now($invoice->timezone)->toDateString()];
    }
}
