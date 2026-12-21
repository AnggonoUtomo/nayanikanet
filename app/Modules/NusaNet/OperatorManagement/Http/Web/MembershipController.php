<?php

namespace App\Modules\NusaNet\OperatorManagement\Http\Web;

use App\Modules\NusaNet\OperatorManagement\Application\Actions\ManageOperatorMembership;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\MembershipsTable;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class MembershipController
{
    public function index(Request $request)
    {
        $ctx = app(RequestOperatorContext::class)->current;
        Gate::authorize('viewAny', [OperatorMembership::class, $ctx]);

        return Inertia::render('NusaNet/OperatorManagement/Members', ['operator' => Operator::findOrFail($ctx->operatorId)->only('id', 'name', 'code'), 'table' => app(MembershipsTable::class)->for($request), 'roles' => $ctx->allowsRoles('owner') ? OperatorMembership::ROLES : array_intersect_key(OperatorMembership::ROLES, array_flip(['cashier', 'network-admin'])), 'canManage' => Gate::allows('manage', [OperatorMembership::class, $ctx])]);
    }

    public function store(Request $request, ManageOperatorMembership $action)
    {
        try {
            $action->create($request->user(), app(RequestOperatorContext::class)->current, $request->except('_token'));
        } catch (ValidationException $e) {
            $request->replace([]);
            throw $e;
        }

        return back(303)->with('message', 'Keanggotaan dibuat. Akun baru perlu verifikasi email.');
    }

    public function update(Request $request, string $membership, ManageOperatorMembership $action)
    {
        try {
            $action->update($request->user(), app(RequestOperatorContext::class)->current, $membership, $request->except('_token', '_method'));
        } catch (ValidationException $e) {
            $request->replace([]);
            throw $e;
        }

        return to_route('tenant.members.index', [], 303)->with('message', 'Keanggotaan diperbarui.');
    }

    public function resend(Request $request, string $membership, ManageOperatorMembership $action)
    {
        $action->resend($request->user(), app(RequestOperatorContext::class)->current, $membership);

        return back(303)->with('message', 'Aktivasi dikirim ulang.');
    }
}
