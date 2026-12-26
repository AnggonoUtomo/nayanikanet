<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Queries;

use App\Core\Tables\SavedTableView;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableDefinition;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Core\Tables\TableValidation;
use App\Modules\NusaNet\CustomerService\Application\Queries\SubscriptionData;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkAccount;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class NetworkAccountsTable
{
    public function definition($actor, string $id): TableDefinition
    {
        $ctx = app(RequestOperatorContext::class)->current;
        Gate::forUser($actor)->authorize('viewAny', [NetworkAccount::class, $ctx]);
        abort_unless($id === 'tenant.network-accounts.'.$ctx->operatorId, 403);

        return new TableDefinition($id, [
            ['key' => 'ppp_username', 'label' => 'Akun PPPoE', 'sortable' => true, 'required' => true],
            ['key' => 'router_name', 'label' => 'Router', 'sortable' => true],
            ['key' => 'customer_name', 'label' => 'Pelanggan / langganan', 'sortable' => true],
            ['key' => 'profile', 'label' => 'Profil pengamatan', 'sortable' => true],
            ['key' => 'status', 'label' => 'Kondisi', 'sortable' => true],
            ['key' => 'observed_at', 'label' => 'Diamati', 'sortable' => true],
        ], [['key' => 'status', 'label' => 'Kondisi', 'options' => ['all' => 'Semua kondisi', ...NetworkAccount::LABELS]]], 'ppp_username');
    }

    public function for(Request $request): array
    {
        $request->validate(['view' => 'sometimes|nullable|ulid', 'reset' => 'sometimes|boolean'], TableValidation::MESSAGES, TableValidation::ATTRIBUTES);
        $actor = $request->user();
        $ctx = app(RequestOperatorContext::class)->current;
        $id = 'tenant.network-accounts.'.$ctx->operatorId;
        $definition = $this->definition($actor, $id);
        $settings = app(TableSettings::class)->for($actor, $id);
        $saved = $request->filled('view') ? app(SavedTableViews::class)->owned($actor, $id, $request->input('view')) : null;
        if (! $saved && ! $request->hasAny(['view', 'reset', 'search', 'sort', 'direction', 'per_page', 'columns', 'filters'])) {
            $saved = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $id)->where('is_default', true)->first();
        }
        $restored = $saved ? app(TableState::class)->restore($saved->definition, $definition, $settings, $actor) : null;
        $state = app(TableState::class)->parse(array_replace($restored['state'] ?? [], $request->all()), $definition, $settings, $actor);
        $routers = Router::where('operator_id', $ctx->operatorId)->orderBy('id')->get()->keyBy('id');
        $evidence = app(NetworkAccountEvidence::class)->forRouters($routers);
        $mappings = NetworkAccount::where('operator_id', $ctx->operatorId)->orderBy('id')->get();
        $subscriptions = app(SubscriptionData::class)->networkTargets($actor, $ctx, $mappings->pluck('subscription_id')->unique()->all());
        $events = DB::table('network_account_events')->where('operator_id', $ctx->operatorId)->orderBy('revision')->get()->groupBy('network_account_id');
        $rows = [];
        $claimed = [];
        foreach ($mappings as $m) {
            $r = $routers[$m->router_id];
            $e = $evidence[$r->id];
            $t = app(NetworkAccountEvidence::class)->target($e, $m->ppp_username);
            $s = $subscriptions[$m->subscription_id];
            $ready = app(NetworkAccountEvidence::class)->matchesManaged($m, $e, $t) && $s['eligible'] && $s['revision'] === $m->subscription_revision;
            $status = $m->status === 'RELEASED' || $ready ? $m->status : ($t['ready'] ? 'CONFLICT' : $t['status']);
            $reason = $m->status === 'RELEASED' || $ready ? null : ($t['reason'] ?? 'Akun atau langganan berubah. Lepas dan cocokkan kembali.');
            if ($m->status !== 'RELEASED') {
                $claimed[$r->id][$m->ppp_username] = true;
            }
            $can = [];
            foreach (['approve', 'manage', 'release'] as $action) {
                $allowed = $action === 'release' ? $m->status !== 'RELEASED' : ($ready && $m->status === ($action === 'approve' ? 'MATCHED' : 'APPROVED'));
                $can[$action] = ! $m->is_example && $allowed && Gate::forUser($actor)->allows($action, [NetworkAccount::class, $ctx]);
            }
            $rows[] = ['id' => $m->id, 'mapping_id' => $m->id, 'router_id' => $r->id, 'router_name' => $r->name, 'ppp_username' => $m->ppp_username, 'profile' => $t['profile'], 'disabled' => $t['disabled'], 'subscription_id' => $m->subscription_id, 'customer_id' => $s['customer_id'], 'customer_name' => $s['customer_name'], 'customer_number' => $s['customer_number'], 'location_address' => $s['location_address'], 'status' => $status, 'stored_status' => $m->status, 'state_label' => NetworkAccount::LABELS[$status], 'revision' => $m->revision, 'observation_id' => $e['observation_id'], 'observed_at' => $e['observed_at'], 'reason' => $m->reason, 'issue' => $reason, 'is_example' => $m->is_example, 'managed_fields' => $m->managed_fields, 'approved_at' => $m->approved_at?->toIso8601String(), 'can' => ['match' => false, ...$can], 'history' => collect($events[$m->id] ?? [])->map(fn ($ev) => ['action' => $ev->action, 'status' => NetworkAccount::LABELS[$ev->status], 'revision' => $ev->revision, 'reason' => $ev->reason, 'created_at' => CarbonImmutable::parse($ev->created_at)->toIso8601String()])->all()];
        }
        if ($ctx->allowsRoles('network-admin')) {
            foreach ($routers as $r) {
                $e = $evidence[$r->id];
                foreach (array_unique(array_column($e['rows'], 'name')) as $name) {
                    if (isset($claimed[$r->id][$name])) {
                        continue;
                    }
                    $t = app(NetworkAccountEvidence::class)->target($e, $name);
                    $status = $t['ready'] ? 'DISCOVERED' : $t['status'];
                    $rows[] = ['id' => 'discovered-'.$r->id.'-'.hash('sha256', $name), 'mapping_id' => null, 'router_id' => $r->id, 'router_name' => $r->name, 'ppp_username' => $name, 'profile' => $t['profile'], 'disabled' => $t['disabled'], 'subscription_id' => null, 'customer_id' => null, 'customer_name' => '', 'customer_number' => '', 'location_address' => '', 'status' => $status, 'stored_status' => null, 'state_label' => NetworkAccount::LABELS[$status], 'revision' => null, 'observation_id' => $e['observation_id'], 'observed_at' => $e['observed_at'], 'reason' => null, 'issue' => $t['reason'], 'is_example' => false, 'managed_fields' => [], 'approved_at' => null, 'history' => [], 'can' => ['match' => $t['ready'] && Gate::forUser($actor)->allows('match', [NetworkAccount::class, $ctx]), 'approve' => false, 'manage' => false, 'release' => false]];
                }
            }
        }
        $rows = collect($rows)->filter(fn ($r) => ($state['filters']['status'] === 'all' || $r['status'] === $state['filters']['status']) && ($state['search'] === '' || mb_stripos(implode(' ', [$r['ppp_username'], $r['router_name'], $r['customer_name'], $r['customer_number']]), $state['search']) !== false));
        $rows = $rows->sortBy([[$state['sort'], $state['direction']], ['id', 'asc']])->values();
        $total = $rows->count();
        $last = max(1, (int) ceil($total / $state['per_page']));
        $state['page'] = min($state['page'], $last);
        $views = SavedTableView::where('owner_user_id', $actor->id)->where('table_id', $id)->orderBy('name')->get()->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'is_default' => $v->is_default, 'url' => route('table-views.update', ['table' => $id, 'view' => $v->id])])->all();

        return ['tableId' => $id, 'data' => $rows->forPage($state['page'], $state['per_page'])->values()->all(), 'state' => $state, 'settings' => $settings, 'meta' => ['current_page' => $state['page'], 'last_page' => $last, 'per_page' => $state['per_page'], 'total' => $total, 'from' => $total ? ($state['page'] - 1) * $state['per_page'] + 1 : 0, 'to' => min($total, $state['page'] * $state['per_page'])], 'columns' => $definition->columnsFor($actor), 'filters' => $definition->filters, 'views' => $views, 'view_id' => $saved?->id, 'notice' => ($restored['changed'] ?? false) ? 'Tampilan disesuaikan.' : null, 'can' => ['bulk' => false, 'export' => false], 'routes' => ['index' => route('tenant.network-accounts.index'), 'views' => route('table-views.store', ['table' => $id]), 'bulk' => '', 'export' => '']];
    }
}
