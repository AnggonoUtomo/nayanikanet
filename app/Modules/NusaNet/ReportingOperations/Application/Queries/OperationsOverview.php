<?php

namespace App\Modules\NusaNet\ReportingOperations\Application\Queries;

use App\Core\Support\RecoveryState;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\CustomerService\Application\Queries\OperationsSummary;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\ReportingOperations\Policies\OperationsPolicy;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\System\SystemHealth\Application\Queries\SystemDiagnostics;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OperationsOverview
{
    public function read(User $actor, ?OperatorContext $ctx): array
    {
        Gate::forUser($actor)->authorize($ctx ? 'viewAny' : 'platform', [OperationsPolicy::class, $ctx]);
        $id = $ctx?->operatorId;
        $r = ['observed_at' => now()->toIso8601String(), 'stale_at' => now()->addMinutes(5)->toIso8601String(),
            'customers' => app(OperationsSummary::class)->read($id),
            'recovery_ready' => app(RecoveryState::class)->ready(), 'production' => 'TUNDA',
            'limitations' => ['Endpoint API-SSL publik belum diuji.', 'Modem pelanggan fisik belum diuji pada alur tulis.', 'Gateway Ubuntu lab belum memulihkan konfigurasi otomatis setelah reboot.', 'Kesiapan server tujuan dan penerimaan operator harus dibuktikan.'],
            'can_review' => Gate::forUser($actor)->allows($ctx ? 'review' : 'platformReview', [OperationsPolicy::class, $ctx])];
        if (! $ctx || Gate::forUser($actor)->allows('viewAny', [Invoice::class, $ctx])) {
            $r['finance'] = app(\App\Modules\NusaNet\Billing\Application\Queries\OperationsSummary::class)->read($id);
        }
        if (! $ctx || Gate::forUser($actor)->allows('viewAny', [Router::class, $ctx])) {
            $r['network'] = app(\App\Modules\NusaNet\RouterOperations\Application\Queries\OperationsSummary::class)->read($id);
            $r['connectors'] = app(\App\Modules\NusaNet\LocalConnector\Application\Queries\OperationsSummary::class)->read($id);
            $r['connections'] = app(\App\Modules\NusaNet\NetworkConnection\Application\Queries\OperationsSummary::class)->read($id);
        }
        if (! $ctx) {
            $r['pilot_operators'] = app(\App\Modules\NusaNet\OperatorManagement\Application\Queries\OperationsSummary::class)->pilotOptions();
            $r['operators'] = app(\App\Modules\NusaNet\OperatorManagement\Application\Queries\OperationsSummary::class)->read(null);
            $r['system'] = app(SystemDiagnostics::class)->snapshot();
        }
        $r['reviews'] = DB::table('pilot_reviews')->when($id, fn ($q) => $q->where('operator_id', $id))->orderByDesc('created_at')->limit(20)->get(['id', 'decision', 'scope', 'signer_name', 'commit', 'reason', 'created_at'])->all();

        return $r;
    }
}
