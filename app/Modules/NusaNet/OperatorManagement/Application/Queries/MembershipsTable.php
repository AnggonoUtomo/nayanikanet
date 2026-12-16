<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Queries;

use App\Core\Tables\SavedTableView;
use App\Core\Tables\SavedTableViews;
use App\Core\Tables\TableDefinition;
use App\Core\Tables\TableRegistry;
use App\Core\Tables\TableSettings;
use App\Core\Tables\TableState;
use App\Core\Tables\TableValidation;
use App\Modules\NusaNet\OperatorManagement\Application\Actions\ManageOperatorMembership;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\OperatorManagement\Policies\OperatorMembershipPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class MembershipsTable
{
    public function context(User $actor): OperatorContext
    {
        $ctx = app(RequestOperatorContext::class)->current
            ?? app(ResolveOperatorContext::class)->resolve($actor, request()->session()->get('current_operator_id'));
        Gate::forUser($actor)->authorize('viewAny', [OperatorMembership::class, $ctx]);

        return $ctx;
    }

    public function definition(User $actor, string $tableId): TableDefinition
    {
        $ctx = $this->context($actor);
        abort_unless($tableId === 'tenant.members.'.$ctx->operatorId, 403);

        return new TableDefinition($tableId, [['key' => 'name', 'label' => 'Nama', 'sortable' => true, 'required' => true], ['key' => 'email', 'label' => 'Email', 'sortable' => true], ['key' => 'role', 'label' => 'Peran', 'sortable' => false], ['key' => 'status', 'label' => 'Status', 'sortable' => true]], [['key' => 'status', 'label' => 'Status', 'options' => ['all' => 'Semua status', 'ACTIVE' => 'Aktif', 'PENDING_ACTIVATION' => 'Menunggu aktivasi', 'SUSPENDED' => 'Ditangguhkan']]], 'name');
    }

    public function query(User $actor, array $state)
    {
        $ctx = $this->context($actor);
        $q = OperatorMembership::where('operator_id', $ctx->operatorId)
            ->join('users', 'users.id', '=', 'operator_memberships.user_id')->select('operator_memberships.*');
        if ($state['search'] !== '') {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $state['search']).'%';
            $q->where(fn ($q) => $q->whereRaw('users.name ILIKE ?', [$pattern])->orWhereRaw('users.email ILIKE ?', [$pattern]));
        }
        if ($state['filters']['status'] !== 'all') {
            $q->where('operator_memberships.status', $state['filters']['status']);
        }
        $sort = in_array($state['sort'], ['name', 'email']) ? 'users.'.$state['sort'] : 'operator_memberships.'.$state['sort'];

        return $q->orderBy($sort, $state['direction'])->orderBy('operator_memberships.id');
    }

    private function row(User $actor, $member): array
    {
        $ctx = $this->context($actor);
        $policy = app(OperatorMembershipPolicy::class);

        return ['id' => $member->id, 'name' => $member->user?->name ?? 'Akun tidak tersedia', 'email' => $member->user?->email, 'role' => OperatorMembership::ROLES[$member->role_key], 'role_key' => $member->role_key, 'status' => $member->status, 'version' => app(ManageOperatorMembership::class)->version($member), 'canManage' => $policy->canAssign($actor, $ctx, $member->role_key, $member->role_key, $member->user_id), 'needsActivation' => (bool) $member->user?->needsEmailVerification()];
    }

    public function for(Request $request): array
    {
        $request->validate(['view' => 'sometimes|nullable|ulid', 'reset' => 'sometimes|boolean'], TableValidation::MESSAGES, TableValidation::ATTRIBUTES);
        $actor = $request->user();
        $definition = app(TableRegistry::class)->definition('tenant.members.'.$this->context($actor)->operatorId, $actor);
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
        $data = $query->forPage($state['page'], $state['per_page'])->with('user')->get()->map(fn ($item) => $this->row($actor, $item))->all();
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
            'routes' => ['index' => route('tenant.members.index'), 'views' => route('table-views.store', ['table' => $definition->id]),
                'bulk' => '', 'export' => '']];
    }
}
