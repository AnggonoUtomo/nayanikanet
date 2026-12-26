<?php

namespace App\Modules\NusaNet\Billing\Application\Queries;

use App\Modules\NusaNet\Billing\Policies\BillingReportPolicy;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BillingEligibility
{
    /** Sidik perubahan penagihan, tanpa memberikan rincian uang kepada modul jaringan. */
    public function networkDecision(User $actor, OperatorContext $ctx, string $subscription): array
    {
        $state = $this->one($actor, $ctx, $subscription);
        $invoices = DB::table('invoices')->where('operator_id', $ctx->operatorId)->where('subscription_id', $subscription)->orderBy('id')->get(['id', 'status', 'total', 'outstanding', 'revision']);
        $payments = DB::table('payments')->where('operator_id', $ctx->operatorId)->whereIn('invoice_id', $invoices->pluck('id'))->where('status', 'CONFIRMED')->orderBy('id')->get(['id', 'invoice_id', 'amount']);

        return ['state' => $state['state'], 'hash' => hash('sha256', json_encode([$invoices, $payments], JSON_THROW_ON_ERROR))];
    }

    public function one(User $actor, OperatorContext $ctx, string $subscription): array
    {
        return $this->many($actor, $ctx, [$subscription])[$subscription];
    }

    public function many(User $actor, OperatorContext $ctx, array $subscriptions): array
    {
        Gate::forUser($actor)->authorize('eligibility', [BillingReportPolicy::class, $ctx]);
        $payments = DB::table('payments')->where('operator_id', $ctx->operatorId)->where('status', 'CONFIRMED')->groupBy('invoice_id')->selectRaw('invoice_id, SUM(amount) AS paid');
        $rows = DB::table('invoices AS i')->where('i.operator_id', $ctx->operatorId)->whereIn('i.subscription_id', $subscriptions)->whereIn('i.status', ['UNPAID', 'PARTIAL', 'PAID'])
            ->leftJoinSub($payments, 'p', 'p.invoice_id', '=', 'i.id')->groupBy('i.subscription_id')->selectRaw('i.subscription_id, COUNT(*) AS count, SUM(i.total-COALESCE(p.paid,0)) AS outstanding, BOOL_OR(i.outstanding <> i.total-COALESCE(p.paid,0) OR i.total<COALESCE(p.paid,0)) AS inconsistent')->get()->keyBy('subscription_id');
        $result = [];
        foreach ($subscriptions as $id) {
            $row = $rows->get($id);
            $state = ! $row ? 'NO_INVOICE' : ($row->inconsistent ? 'CHECK' : ((int) $row->outstanding > 0 ? 'HAS_BALANCE' : 'CLEAR'));
            $result[$id] = ['state' => $state, 'label' => ['NO_INVOICE' => 'Belum ada tagihan terbit', 'HAS_BALANCE' => 'Masih memiliki sisa tagihan', 'CLEAR' => 'Layak ditinjau secara penagihan', 'CHECK' => 'Saldo perlu diperiksa operator'][$state], 'network_state' => 'UNKNOWN'];
        }

        return $result;
    }
}
