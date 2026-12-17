<?php

namespace App\Modules\NusaNet\Billing\Application\Queries;

use App\Modules\NusaNet\Billing\Policies\BillingReportPolicy;
use App\Modules\NusaNet\CustomerService\Application\Queries\ServiceOverview;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;

class BillingDashboard
{
    public function read(User $actor, OperatorContext $ctx, array $input): array
    {
        Gate::forUser($actor)->authorize('eligibility', [BillingReportPolicy::class, $ctx]);
        $source = app(ServiceOverview::class)->read($actor, $ctx);
        $eligibility = app(BillingEligibility::class)->many($actor, $ctx, array_column($source['services'], 'id'));
        $source['services'] = array_map(fn ($s) => [...$s, 'eligibility' => $eligibility[$s['id']]], $source['services']);
        $query = app(BillingReport::class);
        $asOf = $query->asOf($ctx, []);
        $period = validator(['period' => $input['period'] ?? substr($asOf, 0, 7)], ['period' => 'required|date_format:Y-m'], ['*' => 'Periode harus berupa tahun-bulan.'])->validate()['period'];
        $result = [...$source, 'period' => $period, 'observed_at' => now()->toIso8601String(), 'stale_at' => now()->addMinutes(5)->toIso8601String(), 'network_state' => 'UNKNOWN'];
        if (Gate::forUser($actor)->allows('viewAny', [BillingReportPolicy::class, $ctx])) {
            $result['finance'] = $query->summary($query->query($actor, $ctx, $asOf)->where('period', $period.'-01'));
            $result['trend'] = [];
            for ($i = 5; $i >= 0; $i--) {
                $month = CarbonImmutable::createFromFormat('!Y-m', $period)->subMonths($i)->format('Y-m');
                $result['trend'][] = ['period' => $month, 'amount' => (int) $query->query($actor, $ctx, $asOf)->where('period', $month.'-01')->sum('paid')];
            }
        }

        return $result;
    }
}
