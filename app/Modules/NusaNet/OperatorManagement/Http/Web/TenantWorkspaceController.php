<?php

namespace App\Modules\NusaNet\OperatorManagement\Http\Web;

use App\Modules\NusaNet\Billing\Application\Queries\BillingDashboard;
use App\Modules\NusaNet\OperatorManagement\Application\Actions\RecordOperatorAudit;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AccessControl\Domain\AccessRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

class TenantWorkspaceController
{
    public function select(Request $request)
    {
        $system = AccessRules::system($request->user());
        abort_if(($request->user()->hasAnyRole(AccessRules::RESERVED) && ! $system) || $request->user()->needsEmailVerification(), 403);
        if ($request->boolean('reset')) {
            $request->session()->forget('operator_intended_route');
        }
        if ($system) {
            $operators = Operator::where('status', 'ACTIVE')->orderBy('name')->get(['id', 'name', 'code', 'status']);

            return Inertia::render('NusaNet/OperatorManagement/Select', ['systemAccess' => true, 'memberships' => $operators->map(fn ($operator) => ['operator_id' => $operator->id, 'name' => $operator->name, 'code' => $operator->code, 'status' => $operator->status, 'membership_status' => 'ACTIVE', 'role' => 'Super System'])]);
        }
        $members = OperatorMembership::where('user_id', $request->user()->id)->with('operator')->get();
        $options = $members->filter(fn ($m) => $m->status === 'ACTIVE' && $m->operator->status === 'ACTIVE')->values();
        $selected = $options->firstWhere('operator_id', $request->session()->get('current_operator_id'));
        if (! $request->boolean('reset') && ($selected || $options->count() === 1)) {
            $request->session()->put('current_operator_id', ($selected ?? $options->first())->operator_id);

            return to_route('tenant.dashboard');
        }

        return Inertia::render('NusaNet/OperatorManagement/Select', ['systemAccess' => false, 'memberships' => $members->map(fn ($m) => ['operator_id' => $m->operator_id, 'name' => $m->operator->name, 'code' => $m->operator->code, 'status' => $m->operator->status, 'membership_status' => $m->status, 'role' => OperatorMembership::ROLES[$m->role_key]])]);
    }

    public function switch(Request $request, ResolveOperatorContext $resolver)
    {
        abort_if($request->exists('role_key'), 403);
        $context = $resolver->resolve($request->user(), $request->input('operator_id'));
        if ($context->roleKey === AccessRules::SYSTEM) {
            app(RecordOperatorAudit::class)->execute($request->user(), $context->operatorId, 'operator.context.selected', ['operator_id' => $request->session()->get('current_operator_id')], ['operator_id' => $context->operatorId, 'access' => AccessRules::SYSTEM]);
        }
        $request->session()->put('current_operator_id', $context->operatorId);
        $request->session()->regenerateToken();
        $intended = $request->session()->pull('operator_intended_route');
        if (is_array($intended) && is_string($intended['name'] ?? null) && str_starts_with($intended['name'], 'tenant.')
            && is_array($intended['parameters'] ?? null) && Route::has($intended['name'])) {
            return to_route($intended['name'], $intended['parameters'], 303);
        }

        return to_route('tenant.dashboard', [], 303);
    }

    public function index(Request $request)
    {
        $context = app(RequestOperatorContext::class)->current;

        return Inertia::render('NusaNet/OperatorManagement/Dashboard', ['operator' => Operator::findOrFail($context->operatorId)->only('id', 'name', 'code', 'status', 'timezone'), 'role' => $context->roleKey === AccessRules::SYSTEM ? 'Super System' : OperatorMembership::ROLES[$context->roleKey], 'overview' => Gate::allows('tenant.billing.eligibility') ? app(BillingDashboard::class)->read($request->user(), $context, $request->all()) : null, 'canSettings' => $context->allowsRoles('owner', 'admin')]);
    }
}
