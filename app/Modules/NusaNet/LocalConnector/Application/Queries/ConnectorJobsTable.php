<?php

namespace App\Modules\NusaNet\LocalConnector\Application\Queries;

use App\Core\Tables\SavedTableView;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableDefinition;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Core\Tables\TableValidation;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\ConnectorJob;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ConnectorJobsTable
{
    public function context(User $actor, bool $platform = false): ?OperatorContext
    {
        $ctx = $platform ? null : (app(RequestOperatorContext::class)->current ?? app(ResolveOperatorContext::class)->resolve($actor, request()->session()->get('current_operator_id')));
        Gate::forUser($actor)->authorize('viewAny', [ConnectorJob::class, $ctx]);

        return $ctx;
    }

    public function definition(User $actor, string $tableId): TableDefinition
    {
        $platform = $tableId === 'platform.connector-jobs';
        $ctx = $this->context($actor, $platform);
        abort_unless($platform || $tableId === 'tenant.connector-jobs.'.$ctx->operatorId, 403);

        return new TableDefinition($tableId, [
            ...($platform ? [['key' => 'operator_name', 'label' => 'Operator', 'sortable' => true]] : []),
            ['key' => 'id', 'label' => 'Tugas', 'sortable' => true, 'required' => true],
            ['key' => 'connector_name', 'label' => 'Connector', 'sortable' => true],
            ['key' => 'status', 'label' => 'Status', 'sortable' => true],
            ['key' => 'attempts', 'label' => 'Percobaan', 'sortable' => true],
            ['key' => 'created_at', 'label' => 'Diminta', 'sortable' => true],
            ['key' => 'expires_at', 'label' => 'Batas waktu', 'sortable' => true],
        ], [['key' => 'status', 'label' => 'Status', 'options' => ['all' => 'Semua status', ...ConnectorJob::LABELS]]], 'created_at');
    }

    public function query(User $actor, array $state, bool $platform = false)
    {
        $ctx = $this->context($actor, $platform);
        $q = ConnectorJob::join('operators', 'operators.id', '=', 'connector_jobs.operator_id')->leftJoin('connectors', 'connectors.id', '=', 'connector_jobs.connector_id')->select('connector_jobs.*', 'operators.name as operator_name', 'connectors.name as connector_name')->when($ctx, fn ($q) => $q->where('connector_jobs.operator_id', $ctx->operatorId));
        if ($state['search'] !== '') {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $state['search']).'%';
            $q->where(fn ($q) => $q->whereRaw('connector_jobs.id ILIKE ?', [$pattern])->orWhereRaw('connectors.name ILIKE ?', [$pattern])->when($platform, fn ($q) => $q->orWhereRaw('operators.name ILIKE ?', [$pattern])));
        }
        if ($state['filters']['status'] !== 'all') {
            $q->whereRaw('('.ConnectorJobData::sql().') = ?', [...ConnectorJobData::bindings(), $state['filters']['status']]);
        }
        if ($state['sort'] === 'status') {
            $q->orderByRaw(ConnectorJobData::sql().' '.$state['direction'], ConnectorJobData::bindings());
        } else {
            $column = match ($state['sort']) {
                'operator_name' => 'operators.name', 'connector_name' => 'connectors.name', default => 'connector_jobs.'.$state['sort']
            };
            $q->orderBy($column, $state['direction']);
        }

        return $q->orderBy('connector_jobs.id');
    }

    public function for(Request $request, bool $platform = false): array
    {
        $request->validate(['view' => 'sometimes|nullable|ulid', 'reset' => 'sometimes|boolean'], TableValidation::MESSAGES, TableValidation::ATTRIBUTES);
        $actor = $request->user();
        $ctx = $this->context($actor, $platform);
        $tableId = $platform ? 'platform.connector-jobs' : 'tenant.connector-jobs.'.$ctx->operatorId;
        $definition = app(TableRegistry::class)->definition($tableId, $actor);
        $settings = app(TableSettings::class)->for($actor, $definition->id);
        $saved = null;
        if ($request->filled('view')) {
            abort_unless(Str::isUlid($request->input('view')), 404);
            $saved = app(SavedTableViews::class)->owned($actor, $definition->id, $request->input('view'));
        } elseif (! $request->hasAny(['view', 'reset', 'search', 'sort', 'direction', 'per_page', 'columns', 'filters'])) {
            $saved = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $definition->id)->where('is_default', true)->first();
        }
        $restored = $saved ? app(TableState::class)->restore($saved->definition, $definition, $settings, $actor) : null;
        $state = app(TableState::class)->parse(array_replace($restored['state'] ?? [], $request->all()), $definition, $settings, $actor);
        $query = $this->query($actor, $state, $platform);
        $total = (clone $query)->count();
        $last = max(1, (int) ceil($total / $state['per_page']));
        $state['page'] = min($state['page'], $last);
        $rows = $query->forPage($state['page'], $state['per_page'])->get();
        $history = DB::table('connector_job_attempts')->whereIn('job_id', $rows->pluck('id'))->orderByDesc('sequence')->get(['job_id', 'sequence', 'status', 'created_at', 'leased_until', 'acknowledged_at', 'finished_at', 'code'])->groupBy('job_id');
        $data = $rows->map(function ($item) use ($actor, $ctx, $history) {
            $item->attempt_history = ($history[$item->id] ?? collect())->take(10)->values()->all();

            return app(ConnectorJobData::class)->present($actor, $ctx, $item);
        })->all();
        $views = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $definition->id)->orderBy('name')->get()->map(fn ($view) => [
            'id' => $view->id, 'name' => $view->name, 'is_default' => $view->is_default,
            'url' => route('table-views.update', ['table' => $definition->id, 'view' => $view->id]),
        ])->all();

        return ['tableId' => $definition->id, 'data' => $data, 'state' => $state, 'settings' => $settings,
            'meta' => ['current_page' => $state['page'], 'last_page' => $last, 'per_page' => $state['per_page'], 'total' => $total,
                'from' => $total ? ($state['page'] - 1) * $state['per_page'] + 1 : 0, 'to' => min($total, $state['page'] * $state['per_page'])],
            'columns' => $definition->columnsFor($actor), 'filters' => $definition->filters,
            'views' => $views, 'view_id' => $saved?->id,
            'notice' => ($restored['changed'] ?? false) ? 'Tampilan disesuaikan karena kolom, izin atau pengaturan telah berubah.' : null,
            'can' => ['bulk' => false,
                'export' => false],
            'routes' => ['index' => route($platform ? 'platform.connector-jobs.index' : 'tenant.connector-jobs.index'), 'views' => route('table-views.store', ['table' => $definition->id]),
                'bulk' => '', 'export' => '']];
    }
}
