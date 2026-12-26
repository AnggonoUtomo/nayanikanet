<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Queries;

use App\Core\Tables\SavedTableView;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableDefinition;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Core\Tables\TableValidation;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\RouterOperations\Domain\RouterAccessGateway;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\RouterReadJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RoutersTable
{
    public function definition($actor, string $id): TableDefinition
    {
        $ctx = app(RequestOperatorContext::class)->current;
        Gate::forUser($actor)->authorize('viewAny', [Router::class, $ctx]);
        abort_unless($id === 'tenant.routers.'.$ctx->operatorId, 403);

        return new TableDefinition($id, [['key' => 'name', 'label' => 'Router', 'sortable' => true, 'required' => true], ['key' => 'connector_name', 'label' => 'Jalur koneksi', 'sortable' => true], ['key' => 'status', 'label' => 'Kondisi', 'sortable' => true], ['key' => 'observed_at', 'label' => 'Diamati', 'sortable' => true]], [['key' => 'status', 'label' => 'Kondisi', 'options' => ['all' => 'Semua kondisi', ...Router::LABELS]]], 'name');
    }

    public function for(Request $request): array
    {
        $request->validate(['view' => 'sometimes|nullable|ulid', 'reset' => 'sometimes|boolean'], TableValidation::MESSAGES, TableValidation::ATTRIBUTES);
        $actor = $request->user();
        $ctx = app(RequestOperatorContext::class)->current;
        $id = 'tenant.routers.'.$ctx->operatorId;
        $definition = $this->definition($actor, $id);
        $settings = app(TableSettings::class)->for($actor, $id);
        $saved = null;
        if ($request->filled('view')) {
            $saved = app(SavedTableViews::class)->owned($actor, $id, $request->input('view'));
        } elseif (! $request->hasAny(['view', 'reset', 'search', 'sort', 'direction', 'per_page', 'columns', 'filters'])) {
            $saved = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $id)->where('is_default', true)->first();
        }
        $restored = $saved ? app(TableState::class)->restore($saved->definition, $definition, $settings, $actor) : null;
        $state = app(TableState::class)->parse(array_replace($restored['state'] ?? [], $request->all()), $definition, $settings, $actor);
        $q = Router::leftJoin('connectors', 'connectors.id', '=', 'routers.connector_id')->join('network_connections as p', 'p.id', '=', 'routers.network_connection_id')->leftJoin('router_observations as o', 'o.id', '=', 'routers.observation_id')->where('routers.operator_id', $ctx->operatorId)->select('routers.*', 'connectors.name as connector_name', 'p.name as profile_name', 'p.status as profile_status', 'p.revision as current_profile_revision', 'connectors.revoked_at as connector_revoked_at', 'o.code as observation_code', 'o.data as observation_data', 'o.job_id as observed_job_id');
        if ($state['search'] !== '') {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $state['search']).'%';
            $q->where(fn ($q) => $q->whereRaw('routers.name ILIKE ?', [$pattern])->orWhereRaw('COALESCE(connectors.name, p.name) ILIKE ?', [$pattern]));
        }
        if ($state['filters']['status'] !== 'all') {
            $q->where('routers.status', $state['filters']['status']);
        }$column = $state['sort'] === 'connector_name' ? DB::raw('COALESCE(connectors.name, p.name)') : 'routers.'.$state['sort'];
        $q->orderBy($column, $state['direction'])->orderBy('routers.id');
        $total = (clone $q)->count();
        $last = max(1, (int) ceil($total / $state['per_page']));
        $state['page'] = min($state['page'], $last);
        $rows = $q->forPage($state['page'], $state['per_page'])->get();
        $jobs = RouterReadJob::whereIn('id', $rows->pluck('latest_job_id')->filter())->get()->keyBy('id');
        $eligible = array_column(app(RouterAccessGateway::class)->options($ctx->operatorId), 'network_connection_id');
        $evidence = app(NetworkAccountEvidence::class)->forRouters($rows);
        $data = $rows->map(function ($r) use ($actor, $ctx, $jobs, $eligible, $evidence) {
            $j = $jobs[$r->latest_job_id] ?? null;
            $expired = $j && in_array($j->status, ['PENDING', 'VALIDATING', 'RUNNING'], true) && ($j->expires_at->isPast() || $j->leased_until?->isPast());
            $state = $expired ? ($j->acknowledged_at ? 'VERIFYING' : 'FAILED') : $j?->status;
            $observation = $r->observation_data ? json_decode($r->observation_data, true) : null;
            if ($observation && ! $ctx->allowsRoles('network-admin')) {
                foreach (['profiles', 'secrets', 'active'] as $kind) {
                    $observation[$kind] = [];
                }
            }

            return ['can_switch' => ($evidence[$r->id]['ready'] ?? false) && Gate::forUser($actor)->allows('tenantCreate', [NetworkConnection::class, $ctx]), 'network_connection_id' => $r->network_connection_id, 'id' => $r->id, 'name' => $r->name, 'transport' => $r->transport, 'connector_name' => $r->connector_name ?? $r->profile_name.' ('.NetworkConnection::MODES[$r->transport].')', 'reference' => $r->reference, 'revision' => $r->revision, 'status' => $r->status, 'state_label' => Router::LABELS[$r->status], 'observed_at' => $r->observed_at?->toIso8601String(), 'stale' => ! in_array($r->network_connection_id, $eligible, true) || ($j && $j->profile_revision !== (int) $r->current_profile_revision) || $r->profile_status !== 'ACTIVE' || ($j && $j->id !== $r->observed_job_id) || $r->connector_revoked_at !== null || ! $r->observed_at || $r->observed_at->lt(now()->subMinutes(5)), 'code' => $r->observation_code, 'observation' => $observation, 'job' => $j ? ['id' => $j->id, 'type' => $j->type, 'status' => $state, 'code' => $expired ? ($j->acknowledged_at ? 'EXECUTION_UNKNOWN' : 'JOB_EXPIRED') : $j->code, 'attempts' => $j->attempts, 'reason' => $j->reason, 'expires_at' => $j->expires_at->toIso8601String()] : null, 'can_inspect' => in_array($r->network_connection_id, $eligible, true) && Gate::forUser($actor)->allows('inspect', [Router::class, $ctx]), 'can_discover' => in_array($r->network_connection_id, $eligible, true) && Gate::forUser($actor)->allows('discover', [Router::class, $ctx])];
        })->all();
        $views = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $id)->orderBy('name')->get()->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'is_default' => $v->is_default, 'url' => route('table-views.update', ['table' => $id, 'view' => $v->id])])->all();

        return ['tableId' => $id, 'data' => $data, 'state' => $state, 'settings' => $settings, 'meta' => ['current_page' => $state['page'], 'last_page' => $last, 'per_page' => $state['per_page'], 'total' => $total, 'from' => $total ? ($state['page'] - 1) * $state['per_page'] + 1 : 0, 'to' => min($total, $state['page'] * $state['per_page'])], 'columns' => $definition->columnsFor($actor), 'filters' => $definition->filters, 'views' => $views, 'view_id' => $saved?->id, 'notice' => ($restored['changed'] ?? false) ? 'Tampilan disesuaikan.' : null, 'can' => ['bulk' => false, 'export' => false], 'routes' => ['index' => route('tenant.routers.index'), 'views' => route('table-views.store', ['table' => $id]), 'bulk' => '', 'export' => '']];
    }
}
