<?php

namespace App\Modules\NusaNet\OperatorManagement\Http\Web;

use App\Modules\NusaNet\Billing\Application\Queries\BillingDashboard;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class TenantWorkspaceController
{
    public function select(Request $request)
    {
        abort_if($request->user()->hasAnyRole(['super-system', 'super-admin']), 403);
        $members = OperatorMembership::where('user_id', $request->user()->id)->with('operator')->get();
        $options = $members->filter(fn ($m) => $m->status === 'ACTIVE' && $m->operator->status === 'ACTIVE')->values();
        $selected = $options->firstWhere('operator_id', $request->session()->get('current_operator_id'));
        if (! $request->boolean('reset') && ($selected || $options->count() === 1)) {
            $request->session()->put('current_operator_id', ($selected ?? $options->first())->operator_id);

            return to_route('tenant.dashboard');
        }

        return Inertia::render('NusaNet/OperatorManagement/Select', ['memberships' => $members->map(fn ($m) => ['operator_id' => $m->operator_id, 'name' => $m->operator->name, 'code' => $m->operator->code, 'status' => $m->operator->status, 'membership_status' => $m->status, 'role' => OperatorMembership::ROLES[$m->role_key]])]);
    }

    public function switch(Request $request, ResolveOperatorContext $resolver)
    {
        $context = $resolver->resolve($request->user(), $request->input('operator_id'));
        $request->session()->put('current_operator_id', $context->operatorId);
        $request->session()->regenerateToken();

        return to_route('tenant.dashboard', [], 303);
    }

    public function index(Request $request)
    {
        $context = app(RequestOperatorContext::class)->current;

        return Inertia::render('NusaNet/OperatorManagement/Dashboard', ['operator' => Operator::findOrFail($context->operatorId)->only('id', 'name', 'code', 'status', 'timezone'), 'role' => OperatorMembership::ROLES[$context->roleKey], 'overview' => Gate::allows('tenant.billing.eligibility') ? app(BillingDashboard::class)->read($request->user(), $context, $request->all()) : null, 'canSettings' => in_array($context->roleKey, ['owner', 'admin'], true)]);
    }
}
