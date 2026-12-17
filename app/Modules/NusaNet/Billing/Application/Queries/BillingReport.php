<?php

namespace App\Modules\NusaNet\Billing\Application\Queries;

use App\Modules\NusaNet\Billing\Policies\BillingReportPolicy;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BillingReport
{
    public function asOf(OperatorContext $ctx, array $input): string
    {
        $today = CarbonImmutable::now(Operator::findOrFail($ctx->operatorId)->timezone)->toDateString();

        return validator(['as_of' => $input['as_of'] ?? $today], ['as_of' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:'.$today], ['*' => 'Tanggal acuan harus valid dan tidak melewati hari ini pada operator.'])->validate()['as_of'];
    }

    public function query(User $actor, OperatorContext $ctx, string $asOf)
    {
        Gate::forUser($actor)->authorize('viewAny', [BillingReportPolicy::class, $ctx]);
        $payments = DB::table('payments')->where('operator_id', $ctx->operatorId)->where('status', 'CONFIRMED')->groupBy('invoice_id')->selectRaw('invoice_id, SUM(amount)::bigint AS paid');
        $source = DB::table('invoices AS i')->where('i.operator_id', $ctx->operatorId)->whereIn('i.status', ['UNPAID', 'PARTIAL', 'PAID'])
            ->leftJoinSub($payments, 'p', 'p.invoice_id', '=', 'i.id')->selectRaw("i.id, i.subscription_id, i.number, i.period, i.due_at, i.total, i.status, i.revision, i.snapshot->>'customer_name' AS customer_name, COALESCE(p.paid,0)::bigint AS paid, (i.total-COALESCE(p.paid,0))::bigint AS outstanding, (i.outstanding <> i.total-COALESCE(p.paid,0)) AS inconsistent")
            ->selectRaw('CASE WHEN i.total-COALESCE(p.paid,0)>0 THEN GREATEST(0, CAST(? AS date)-i.due_at) ELSE 0 END AS age', [$asOf]);

        return DB::query()->fromSub($source, 'report');
    }

    public function summary($query): array
    {
        $s = DB::query()->fromSub(clone $query, 'r')->selectRaw('COUNT(*) AS count, COALESCE(SUM(total),0) AS total, COALESCE(SUM(paid),0) AS paid, COALESCE(SUM(outstanding),0) AS outstanding, COUNT(*) FILTER (WHERE age>0 AND outstanding>0) AS overdue, COUNT(*) FILTER (WHERE inconsistent OR outstanding<0) AS inconsistent')->first();
        $summary = array_map('intval', (array) $s);
        $summary['aging'] = [];
        foreach (['Belum lewat tempo' => 'age=0', '1-7 hari' => 'age BETWEEN 1 AND 7', '8-30 hari' => 'age BETWEEN 8 AND 30', 'Lebih dari 30 hari' => 'age>30'] as $label => $condition) {
            $summary['aging'][] = ['label' => $label, 'amount' => (int) (clone $query)->whereRaw($condition)->where('outstanding', '>', 0)->sum('outstanding')];
        }

        return $summary;
    }

    public function row(object $r): array
    {
        return [...(array) $r, 'period' => substr($r->period, 0, 7), 'total' => (int) $r->total, 'paid' => (int) $r->paid, 'outstanding' => (int) $r->outstanding, 'age' => (int) $r->age, 'inconsistent' => (bool) $r->inconsistent];
    }
}
