<?php

namespace App\Modules\NusaNet\CustomerService\Application\Queries;

use App\Core\Tables\SavedTableView;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableDefinition;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Core\Tables\TableValidation;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\InternetPackage;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PackagesTable
{
    public function context(User $actor): OperatorContext
    {
        $ctx = app(RequestOperatorContext::class)->current
            ?? app(ResolveOperatorContext::class)->resolve($actor, request()->session()->get('current_operator_id'));
        Gate::forUser($actor)->authorize('viewAny', [InternetPackage::class, $ctx]);

        return $ctx;
    }

    public function definition(User $actor, string $tableId): TableDefinition
    {
        $ctx = $this->context($actor);
        abort_unless($tableId === 'tenant.packages.'.$ctx->operatorId, 403);

        return new TableDefinition($tableId, [['key' => 'code', 'label' => 'Kode', 'sortable' => true, 'required' => true], ['key' => 'name', 'label' => 'Nama', 'sortable' => true], ['key' => 'speed_label', 'label' => 'Kecepatan', 'sortable' => true], ['key' => 'monthly_price', 'label' => 'Harga bulanan', 'sortable' => true], ['key' => 'active', 'label' => 'Status', 'sortable' => true], ['key' => 'in_use', 'label' => 'Pemakaian', 'sortable' => false], ['key' => 'actions', 'label' => 'Tindakan', 'sortable' => false, 'permission' => 'tenant.packages.update']], [['key' => 'status', 'label' => 'Status', 'options' => ['all' => 'Semua status', 'active' => 'Aktif', 'inactive' => 'Nonaktif']]], 'code');
    }

    public function query(User $actor, array $state)
    {
        $ctx = $this->context($actor);
        $query = InternetPackage::where('operator_id', $ctx->operatorId);
        if ($state['search'] !== '') {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $state['search']).'%';
            $query->where(fn ($q) => $q->whereRaw('name ILIKE ?', [$pattern])->orWhereRaw('code ILIKE ?', [$pattern])->orWhereRaw('speed_label ILIKE ?', [$pattern]));
        }
        if ($state['filters']['status'] !== 'all') {
            $query->where('active', $state['filters']['status'] === 'active');
        }

        $query->select('internet_packages.*');
        if (Schema::hasTable('subscriptions')) {
            $query->selectRaw("EXISTS (SELECT 1 FROM subscriptions s WHERE s.operator_id = internet_packages.operator_id AND s.package_id = internet_packages.id AND s.status <> 'TERMINATED') AS in_use");
        } else {
            $query->selectRaw('false AS in_use');
        }

        return $query->orderBy($state['sort'], $state['direction'])->orderBy('id');
    }

    private function row(User $actor, InternetPackage $package): array
    {
        return [...$package->only('id', 'code', 'name', 'speed_label', 'monthly_price', 'active', 'description', 'revision'), 'in_use' => (bool) $package->in_use];
    }

    public function for(Request $request): array
    {
        $request->validate(['view' => 'sometimes|nullable|ulid', 'reset' => 'sometimes|boolean'], TableValidation::MESSAGES, TableValidation::ATTRIBUTES);
        $actor = $request->user();
        $definition = app(TableRegistry::class)->definition('tenant.packages.'.$this->context($actor)->operatorId, $actor);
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
        $query = $this->query($actor, $state);
        $total = (clone $query)->count();
        $last = max(1, (int) ceil($total / $state['per_page']));
        $state['page'] = min($state['page'], $last);
        $data = $query->forPage($state['page'], $state['per_page'])->get()->map(fn ($item) => $this->row($actor, $item))->all();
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
            'routes' => ['index' => route('tenant.packages.index'), 'views' => route('table-views.store', ['table' => $definition->id]),
                'bulk' => '', 'export' => '']];
    }
}
