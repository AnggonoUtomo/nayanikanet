<?php

namespace App\Modules\NusaNet\OperatorManagement\Http\Web;

use App\Modules\NusaNet\OperatorManagement\Application\Actions\ChangeOperatorStatus;
use App\Modules\NusaNet\OperatorManagement\Application\Actions\CreateOperator;
use App\Modules\NusaNet\OperatorManagement\Application\Actions\RecordOperatorAudit;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\OperatorsTable;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\Identity\Application\Actions\SendAccountVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class OperatorController
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Operator::class);

        return Inertia::render('NusaNet/OperatorManagement/Index', ['table' => fn () => app(OperatorsTable::class)->for($request), 'canCreate' => Gate::allows('create', Operator::class)]);
    }

    public function create()
    {
        Gate::authorize('create', Operator::class);

        return Inertia::render('NusaNet/OperatorManagement/Create');
    }

    public function store(Request $request, CreateOperator $action)
    {
        try {
            $input = $request->except('_token');
            $op = $action->execute($request->user(), $input);
        } catch (ValidationException $e) {
            $request->replace([]);
            throw $e;
        }

        return to_route('operators.show', ['operator' => $op->id], 303)->with('message', 'Operator dibuat. Owner perlu mengaktifkan email.');
    }

    public function show(string $operator, ChangeOperatorStatus $action)
    {
        Gate::authorize('viewAny', Operator::class);
        $op = Operator::findOrFail($operator);

        return Inertia::render('NusaNet/OperatorManagement/Show', ['operator' => $op->only('id', 'code', 'name', 'status', 'timezone', 'activated_at'),
            'owners' => OperatorMembership::where('operator_id', $op->id)->where('role_key', 'owner')->with('user')->get()->map(fn ($m) => ['id' => $m->id, 'name' => $m->user?->name ?? 'Akun tidak tersedia', 'email' => $m->user?->email, 'status' => $m->status, 'verified' => (bool) $m->user?->hasVerifiedEmail()]),
            'version' => $action->version($op), 'canUpdate' => Gate::allows('update', Operator::class)]);
    }

    public function update(Request $request, string $operator, ChangeOperatorStatus $action)
    {
        try {
            $action->execute($request->user(), $operator, $request->except('_token', '_method'));
        } catch (ValidationException $e) {
            $request->replace([]);
            throw $e;
        }

        return back(303)->with('message', 'Status operator diperbarui.');
    }

    public function resend(Request $request, string $operator, string $membership, SendAccountVerification $send)
    {
        Gate::authorize('update', Operator::class);
        $op = Operator::findOrFail($operator);
        abort_if($op->status === 'CLOSED', 403);
        $m = OperatorMembership::where('operator_id', $operator)->where('role_key', 'owner')->findOrFail($membership);
        $user = $m->user;
        abort_unless($user && $user->is_active && $user->needsEmailVerification(), 422);
        if (! $send->execute($user)) {
            throw ValidationException::withMessages(['activation' => 'Aktivasi belum terkirim. Periksa pengaturan email lalu coba kembali.']);
        }
        app(RecordOperatorAudit::class)->execute($request->user(), $operator, 'operator.activation.resent', [], ['membership_id' => $m->id]);

        return back(303)->with('message', 'Tautan aktivasi dikirim ulang.');
    }
}
