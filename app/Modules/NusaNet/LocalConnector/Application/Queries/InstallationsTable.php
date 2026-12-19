<?php

namespace App\Modules\NusaNet\LocalConnector\Application\Queries;

use App\Core\Tables\SavedTableView;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableDefinition;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Core\Tables\TableValidation;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class InstallationsTable
{
    public function context(User $actor, bool $platform = false): ?OperatorContext
    {
        if ($platform) {
            Gate::forUser($actor)->authorize('platformView', Connector::class);

            return null;
        }
        $ctx = app(RequestOperatorContext::class)->current ?? app(ResolveOperatorContext::class)->resolve($actor, request()->session()->get('current_operator_id'));
        Gate::forUser($actor)->authorize('tenantView', [Connector::class, $ctx]);

        return $ctx;
    }

    public function definition(User $actor, string $tableId): TableDefinition
    {
        $platform = $tableId === 'platform.connectors';
        $ctx = $this->context($actor, $platform);
        abort_unless($platform || $tableId === 'tenant.connectors.'.$ctx->operatorId, 403);

        return new TableDefinition($tableId, [
            ...($platform ? [['key' => 'operator_name', 'label' => 'Operator', 'sortable' => true]] : []),
            ['key' => 'name', 'label' => 'Instalasi', 'sortable' => true, 'required' => true],
            ['key' => 'platform', 'label' => 'Platform', 'sortable' => true],
            ['key' => 'version', 'label' => 'Versi', 'sortable' => true],
            ['key' => 'status', 'label' => 'Status', 'sortable' => true],
            ['key' => 'last_seen_at', 'label' => 'Sinyal terakhir', 'sortable' => true],
            ['key' => 'paired_at', 'label' => 'Dipasangkan', 'sortable' => true],
        ], [['key' => 'status', 'label' => 'Status', 'options' => ['all' => 'Semua status', 'OFFLINE' => 'OFFLINE / belum ada sinyal', 'REVOKED' => 'Dicabut aksesnya', 'ONLINE' => 'ONLINE / mutakhir', 'STALE' => 'STALE / terlambat', 'INCOMPATIBLE_VERSION' => 'Tidak kompatibel']], ['key' => 'platform', 'label' => 'Platform', 'options' => ['all' => 'Semua platform', 'windows/amd64' => 'Windows amd64', 'linux/amd64' => 'Linux amd64']]], 'name');
    }

    public function query(User $actor, array $state, bool $platform = false)
    {
        $ctx = $this->context($actor, $platform);
        $q = Connector::query()->join('operators', 'operators.id', '=', 'connectors.operator_id')->select('connectors.*', 'operators.name AS operator_name', 'operators.code AS operator_code')->when($ctx, fn ($q) => $q->where('connectors.operator_id', $ctx->operatorId));
        if ($state['search'] !== '') {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $state['search']).'%';
            $q->where(fn ($q) => $q->whereRaw('connectors.name ILIKE ?', [$pattern])->when($platform, fn ($q) => $q->orWhereRaw('operators.name ILIKE ?', [$pattern])->orWhereRaw('operators.code ILIKE ?', [$pattern])));
        }
        foreach (['status', 'platform'] as $filter) {
            if ($state['filters'][$filter] !== 'all') {
                if ($filter === 'status') {
                    $q->whereRaw('('.ConnectorCondition::sql().') = ?', [...ConnectorCondition::bindings(), $state['filters'][$filter]]);
                } else {
                    $q->where('connectors.'.$filter, $state['filters'][$filter]);
                }
            }
        }

        if ($state['sort'] === 'status') {
            $q->orderByRaw(ConnectorCondition::sql().' '.$state['direction'], ConnectorCondition::bindings());
        } else {
            $q->orderBy($state['sort'] === 'operator_name' ? 'operators.name' : 'connectors.'.$state['sort'], $state['direction']);
        }

        return $q->orderBy('connectors.id');
    }

    public function for(Request $request, bool $platform = false): array
    {
        $request->validate(['view' => 'sometimes|nullable|ulid', 'reset' => 'sometimes|boolean'], TableValidation::MESSAGES, TableValidation::ATTRIBUTES);
        $actor = $request->user();
        $ctx = $this->context($actor, $platform);
        $tableId = $platform ? 'platform.connectors' : 'tenant.connectors.'.$ctx->operatorId;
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
        $data = $query->forPage($state['page'], $state['per_page'])->get()->map(fn ($item) => app(InstallationData::class)->present($actor, $ctx, $item))->all();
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
            'routes' => ['index' => route($platform ? 'platform.connectors.index' : 'tenant.connectors.index'), 'views' => route('table-views.store', ['table' => $definition->id]),
                'bulk' => '', 'export' => '']];
    }
}
