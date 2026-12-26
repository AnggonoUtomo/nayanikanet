<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Queries;

use App\Core\Tables\SavedTableView;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableDefinition;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Modules\NusaNet\Billing\Application\Queries\BillingEligibility;
use App\Modules\NusaNet\CustomerService\Application\Queries\SubscriptionData;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\RouterOperations\Application\Actions\NetworkJobs;
use App\Modules\NusaNet\RouterOperations\Infrastructure\NetworkWriterRegistry;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkAccount;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkDecision;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJob;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class NetworkJobsData
{
    public function definition($actor, string $id): TableDefinition
    {
        $ctx = app(RequestOperatorContext::class)->current;
        Gate::forUser($actor)->authorize('viewAny', [NetworkJob::class, $ctx]);
        abort_unless($id === 'tenant.network-jobs.'.$ctx->operatorId, 403);

        return new TableDefinition($id, [['key' => 'customer_name', 'label' => 'Pelanggan / target', 'sortable' => true, 'required' => true], ['key' => 'operation', 'label' => 'Tindakan', 'sortable' => true], ['key' => 'status', 'label' => 'Hasil', 'sortable' => true], ['key' => 'created_at', 'label' => 'Diminta', 'sortable' => true]], [['key' => 'status', 'label' => 'Kondisi', 'options' => ['all' => 'Semua kondisi', ...NetworkJob::LABELS]]]);
    }

    public function for(Request $request): array
    {
        $request->validate(['account' => 'sometimes|nullable|ulid', 'subscription' => 'sometimes|nullable|ulid', 'customer' => 'sometimes|nullable|ulid', 'view' => 'sometimes|nullable|ulid', 'reset' => 'sometimes|boolean']);
        $u = $request->user();
        $ctx = app(RequestOperatorContext::class)->current;
        $id = 'tenant.network-jobs.'.$ctx->operatorId;
        $def = $this->definition($u, $id);
        $settings = app(TableSettings::class)->for($u, $id);
        $saved = $request->filled('view') ? app(SavedTableViews::class)->owned($u, $id, $request->input('view')) : null;
        if (! $saved && ! $request->hasAny(['view', 'reset', 'search', 'sort', 'direction', 'per_page', 'columns', 'filters'])) {
            $saved = SavedTableView::where('owner_user_id', $u->id)->where('table_id', $id)->where('is_default', true)->first();
        }
        $restored = $saved ? app(TableState::class)->restore($saved->definition, $def, $settings, $u) : null;
        $state = app(TableState::class)->parse(array_replace($restored['state'] ?? [], $request->all()), $def, $settings, $u);
        $mappings = NetworkAccount::where('operator_id', $ctx->operatorId)->whereIn('status', ['MANAGED', 'RELEASED'])->get()->keyBy('id');
        $targets = app(SubscriptionData::class)->networkTargets($u, $ctx, $mappings->pluck('subscription_id')->unique()->all());
        $routers = Router::where('operator_id', $ctx->operatorId)->get()->keyBy('id');
        $accounts = [];
        $decisions = NetworkDecision::where('operator_id', $ctx->operatorId)->get()->keyBy('network_account_id');
        foreach ($mappings as $m) {
            $s = $targets[$m->subscription_id];
            $r = $routers[$m->router_id];
            $decision = $decisions[$m->id] ?? null;
            $accounts[] = ['id' => $m->id, 'subscription_id' => $m->subscription_id, 'customer_id' => $s['customer_id'], 'customer_name' => $s['customer_name'], 'customer_number' => $s['customer_number'], 'location' => $s['location_address'], 'router_name' => $r->name, 'ppp_username' => $m->ppp_username, 'is_example' => $m->is_example, 'managed' => $m->status === 'MANAGED', 'eligible' => $s['eligible'], 'billing' => app(BillingEligibility::class)->one($u, $ctx, $m->subscription_id), 'observed' => $decision?->observed, 'observed_at' => $decision?->observed_at?->toIso8601String(), 'desired_disabled' => $decision?->desired_disabled];
        }
        $byId = collect($accounts)->keyBy('id');
        $query = NetworkJob::query()->join('network_accounts as m', 'm.id', '=', 'network_jobs.network_account_id')->join('subscriptions as s', 's.id', '=', 'm.subscription_id')->join('customers as c', 'c.id', '=', 's.customer_id')->where('network_jobs.operator_id', $ctx->operatorId)->select('network_jobs.*');
        if ($state['filters']['status'] !== 'all') {
            $query->where('network_jobs.status', $state['filters']['status']);
        }
        if ($state['search'] !== '') {
            $matches = collect($accounts)->filter(fn ($a) => mb_stripos($a['customer_name'].' '.$a['ppp_username'], $state['search']) !== false)->pluck('id');
            $query->where(fn ($q) => $q->whereIn('network_jobs.network_account_id', $matches)->orWhere('network_jobs.id', $state['search']));
        }
        $sort = ['customer_name' => 'c.name', 'operation' => 'network_jobs.operation', 'status' => 'network_jobs.status', 'created_at' => 'network_jobs.created_at'][$state['sort']];
        $total = (clone $query)->count();
        $last = max(1, (int) ceil($total / $state['per_page']));
        $state['page'] = min($state['page'], $last);
        $records = $query->orderBy($sort, $state['direction'])->orderBy('network_jobs.id')->offset(($state['page'] - 1) * $state['per_page'])->limit($state['per_page'])->get();
        $acked = DB::table('network_job_attempts')->whereIn('network_job_id', $records->pluck('id'))->whereNotNull('acknowledged_at')->pluck('network_job_id')->all();
        $page = $records->map(function ($j) use ($byId, $acked) {
            $m = $byId[$j->network_account_id] ?? null;

            return ['id' => $j->id, 'account_id' => $j->network_account_id, 'customer_name' => $m['customer_name'] ?? 'Pemetaan terdahulu', 'ppp_username' => $m['ppp_username'] ?? $j->snapshot['target']['ppp_username'], 'router_name' => $m['router_name'] ?? 'Router terdahulu', 'operation' => $j->operation, 'phase' => $j->phase, 'transport' => $j->transport, 'status' => $j->status, 'status_label' => NetworkJob::LABELS[$j->status], 'reason' => $j->reason, 'code' => $j->code, 'before' => $j->before, 'after' => $j->after, 'created_at' => $j->created_at->toIso8601String(), 'verified_at' => $j->verified_at?->toIso8601String(), 'can_cancel' => in_array($j->status, ['PENDING', 'VALIDATING'], true) && ! in_array($j->id, $acked, true)];
        });
        $events = DB::table('network_job_events')->where('operator_id', $ctx->operatorId)->whereIn('network_job_id', $page->pluck('id'))->orderBy('created_at')->get()->groupBy('network_job_id');
        $page = $page->map(fn ($j) => [...$j, 'events' => collect($events[$j['id']] ?? [])->map(fn ($e) => ['event' => $e->event, 'status' => NetworkJob::LABELS[$e->status], 'details' => json_decode($e->details, true), 'created_at' => $e->created_at])->all()])->all();
        $writers = [];
        if (Gate::forUser($u)->allows('platform.network-connections.prepare')) {
            foreach ($routers as $r) {
                if ($r->transport !== 'local_connector') {
                    $writers[] = ['id' => $r->id, 'name' => $r->name, 'options' => app(NetworkWriterRegistry::class)->options($r), 'ready' => DB::table('network_write_access')->where('operator_id', $ctx->operatorId)->where('router_id', $r->id)->exists()];
                }
            }
        }
        $views = SavedTableView::where('owner_user_id', $u->id)->where('table_id', $id)->orderBy('name')->get()->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'is_default' => $v->is_default, 'url' => route('table-views.update', ['table' => $id, 'view' => $v->id])])->all();
        $selected = collect($accounts)->first(fn ($a) => $a['id'] === $request->query('account') || $a['subscription_id'] === $request->query('subscription') || $a['customer_id'] === $request->query('customer'));

        return ['accounts' => $accounts, 'selectedAccountId' => $selected['id'] ?? null, 'writers' => $writers, 'emergency' => app(NetworkJobs::class)->emergencyEnabled(), 'requestKey' => (string) Str::uuid(), 'table' => ['tableId' => $id, 'data' => $page, 'state' => $state, 'settings' => $settings, 'meta' => ['current_page' => $state['page'], 'last_page' => $last, 'per_page' => $state['per_page'], 'total' => $total, 'from' => $total ? ($state['page'] - 1) * $state['per_page'] + 1 : 0, 'to' => min($total, $state['page'] * $state['per_page'])], 'columns' => $def->columnsFor($u), 'filters' => $def->filters, 'views' => $views, 'view_id' => $saved?->id, 'notice' => ($restored['changed'] ?? false) ? 'Tampilan disesuaikan.' : null, 'can' => ['bulk' => false, 'export' => false], 'routes' => ['index' => route('tenant.network-jobs.index'), 'views' => route('table-views.store', ['table' => $id]), 'bulk' => '', 'export' => '']]];
    }
}
