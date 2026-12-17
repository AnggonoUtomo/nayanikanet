<?php

namespace App\Modules\NusaNet\NetworkConnection\Application\Queries;

use App\Core\Tables\SavedTableView;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableDefinition;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Core\Tables\TableValidation;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ConnectionsTable
{
    public function context(User $actor, bool $platform = false): ?OperatorContext
    {
        if ($platform) {
            Gate::forUser($actor)->authorize('platformView', NetworkConnection::class);

            return null;
        }
        $ctx = app(RequestOperatorContext::class)->current ?? app(ResolveOperatorContext::class)->resolve($actor, request()->session()->get('current_operator_id'));
        Gate::forUser($actor)->authorize('tenantView', [NetworkConnection::class, $ctx]);

        return $ctx;
    }

    public function definition(User $actor, string $tableId): TableDefinition
    {
        $platform = $tableId === 'platform.network-connections';
        $ctx = $this->context($actor, $platform);
        abort_unless($platform || $tableId === 'tenant.network-connections.'.$ctx->operatorId, 403);

        return new TableDefinition($tableId, [
            ...($platform ? [['key' => 'operator_name', 'label' => 'Operator', 'sortable' => true]] : []),
            ['key' => 'name', 'label' => 'Profil', 'sortable' => true, 'required' => true],
            ['key' => 'mode', 'label' => 'Mode', 'sortable' => true],
            ['key' => 'status', 'label' => 'Status', 'sortable' => true],
            ['key' => 'verified_at', 'label' => 'Verifikasi berhasil terakhir', 'sortable' => true],
        ], [['key' => 'status', 'label' => 'Status', 'options' => ['all' => 'Semua status', ...NetworkConnection::STATUSES]], ['key' => 'mode', 'label' => 'Mode', 'options' => ['all' => 'Semua mode', ...NetworkConnection::MODES]]], 'name');
    }

    public function query(User $actor, array $state, bool $platform = false)
    {
        $ctx = $this->context($actor, $platform);
        $q = NetworkConnection::query()->with('verification')->join('operators', 'operators.id', '=', 'network_connections.operator_id')->select('network_connections.*', 'operators.name AS operator_name', 'operators.code AS operator_code')->when($ctx, fn ($q) => $q->where('network_connections.operator_id', $ctx->operatorId));
        if ($state['search'] !== '') {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $state['search']).'%';
            $q->where(fn ($q) => $q->whereRaw('network_connections.name ILIKE ?', [$pattern])->when($platform, fn ($q) => $q->orWhereRaw('operators.name ILIKE ?', [$pattern])->orWhereRaw('operators.code ILIKE ?', [$pattern])));
        }
        foreach (['status', 'mode'] as $filter) {
            if ($state['filters'][$filter] !== 'all') {
                $q->where('network_connections.'.$filter, $state['filters'][$filter]);
            }
        }

        return $q->orderBy($state['sort'] === 'operator_name' ? 'operators.name' : 'network_connections.'.$state['sort'], $state['direction'])->orderBy('network_connections.id');
    }

    public function for(Request $request, bool $platform = false): array
    {
        $request->validate(['view' => 'sometimes|nullable|ulid', 'reset' => 'sometimes|boolean'], TableValidation::MESSAGES, TableValidation::ATTRIBUTES);
        $actor = $request->user();
        $ctx = $this->context($actor, $platform);
        $tableId = $platform ? 'platform.network-connections' : 'tenant.network-connections.'.$ctx->operatorId;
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
        $data = $query->forPage($state['page'], $state['per_page'])->get()->map(fn ($item) => app(ConnectionData::class)->present($actor, $ctx, $item))->all();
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
            'routes' => ['index' => route($platform ? 'platform.network-connections.index' : 'tenant.network-connections.index'), 'views' => route('table-views.store', ['table' => $definition->id]),
                'bulk' => '', 'export' => '']];
    }
}
