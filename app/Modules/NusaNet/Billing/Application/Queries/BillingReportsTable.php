<?php

namespace App\Modules\NusaNet\Billing\Application\Queries;

use App\Core\Tables\SavedTableView;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableDefinition;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Core\Tables\TableValidation;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\Billing\Policies\BillingReportPolicy;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class BillingReportsTable
{
    public function context(User $actor): OperatorContext
    {
        $ctx = app(RequestOperatorContext::class)->current
            ?? app(ResolveOperatorContext::class)->resolve($actor, request()->session()->get('current_operator_id'));
        Gate::forUser($actor)->authorize('viewAny', [BillingReportPolicy::class, $ctx]);

        return $ctx;
    }

    public function definition(User $actor, string $tableId): TableDefinition
    {
        $ctx = $this->context($actor);
        abort_unless($tableId === 'tenant.billing-report.'.$ctx->operatorId, 403);

        $periods = Invoice::where('operator_id', $ctx->operatorId)->select('period')->distinct()->orderByDesc('period')->pluck('period')->mapWithKeys(fn ($p) => [substr($p, 0, 7) => substr($p, 0, 7)])->all();

        return new TableDefinition($tableId, [
            ['key' => 'number', 'label' => 'Nomor tagihan', 'sortable' => true, 'required' => true],
            ['key' => 'customer_name', 'label' => 'Pelanggan', 'sortable' => true],
            ['key' => 'period', 'label' => 'Periode', 'sortable' => true],
            ['key' => 'due_at', 'label' => 'Jatuh tempo', 'sortable' => true],
            ['key' => 'total', 'label' => 'Total', 'sortable' => true],
            ['key' => 'paid', 'label' => 'Terkonfirmasi', 'sortable' => true],
            ['key' => 'outstanding', 'label' => 'Sisa', 'sortable' => true],
            ['key' => 'age', 'label' => 'Lewat tempo (hari)', 'sortable' => true],
            ['key' => 'status', 'label' => 'Status', 'sortable' => true],
        ], [
            ['key' => 'period', 'label' => 'Periode tagihan', 'options' => ['all' => 'Semua periode', ...$periods]],
            ['key' => 'balance', 'label' => 'Keadaan', 'options' => ['all' => 'Semua tagihan terbit', 'outstanding' => 'Masih bersisa', 'overdue' => 'Lewat jatuh tempo', 'paid' => 'Lunas']],
        ], 'number');
    }

    public function query(User $actor, array $state, ?string $asOf = null)
    {
        $ctx = $this->context($actor);
        $asOf ??= app(BillingReport::class)->asOf($ctx, request()->all());
        $query = app(BillingReport::class)->query($actor, $ctx, $asOf);
        if ($state['search'] !== '') {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $state['search']).'%';
            $query->where(fn ($q) => $q->whereRaw('number ILIKE ?', [$pattern])->orWhereRaw('customer_name ILIKE ?', [$pattern]));
        }
        if ($state['filters']['period'] !== 'all') {
            $query->where('period', $state['filters']['period'].'-01');
        }
        match ($state['filters']['balance']) {
            'outstanding' => $query->where('outstanding', '>', 0),
            'overdue' => $query->where('outstanding', '>', 0)->where('age', '>', 0),
            'paid' => $query->where('outstanding', 0),
            default => null,
        };

        return $query->orderBy($state['sort'], $state['direction'])->orderBy('id');
    }

    public function for(Request $request): array
    {
        $request->validate(['view' => 'sometimes|nullable|ulid', 'reset' => 'sometimes|boolean'], TableValidation::MESSAGES, TableValidation::ATTRIBUTES);
        $actor = $request->user();
        $definition = app(TableRegistry::class)->definition('tenant.billing-report.'.$this->context($actor)->operatorId, $actor);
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
        $asOf = app(BillingReport::class)->asOf($this->context($actor), $request->all());
        $query = $this->query($actor, $state, $asOf);
        $total = (clone $query)->count();
        $last = max(1, (int) ceil($total / $state['per_page']));
        $state['page'] = min($state['page'], $last);
        $data = (clone $query)->forPage($state['page'], $state['per_page'])->get()->map(fn ($item) => app(BillingReport::class)->row($item))->all();
        $views = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $definition->id)->orderBy('name')->get()->map(fn ($view) => [
            'id' => $view->id, 'name' => $view->name, 'is_default' => $view->is_default,
            'url' => route('table-views.update', ['table' => $definition->id, 'view' => $view->id]),
        ])->all();

        return ['summary' => app(BillingReport::class)->summary($query->reorder()), 'as_of' => $asOf, 'observed_at' => now()->toIso8601String(), 'stale_at' => now()->addMinutes(5)->toIso8601String(), 'tableId' => $definition->id, 'data' => $data, 'state' => $state, 'settings' => $settings,
            'meta' => ['current_page' => $state['page'], 'last_page' => $last, 'per_page' => $state['per_page'], 'total' => $total,
                'from' => $total ? ($state['page'] - 1) * $state['per_page'] + 1 : 0, 'to' => min($total, $state['page'] * $state['per_page'])],
            'columns' => $definition->columnsFor($actor), 'filters' => $definition->filters,
            'views' => $views, 'view_id' => $saved?->id,
            'notice' => ($restored['changed'] ?? false) ? 'Tampilan disesuaikan karena kolom, izin atau pengaturan telah berubah.' : null,
            'can' => ['bulk' => false,
                'export' => false],
            'routes' => ['index' => route('tenant.billing-report.index', ['as_of' => $asOf]), 'views' => route('table-views.store', ['table' => $definition->id]),
                'bulk' => '', 'export' => '']];
    }
}
