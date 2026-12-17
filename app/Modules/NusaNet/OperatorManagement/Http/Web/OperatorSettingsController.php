<?php

namespace App\Modules\NusaNet\OperatorManagement\Http\Web;

use App\Modules\NusaNet\OperatorManagement\Application\Actions\UpdateOperatorSettings;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\OperatorSettingsValues;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorSettingsRegistry;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OperatorSettingsController
{
    public function index(Request $request): Response
    {
        $context = app(RequestOperatorContext::class)->current;
        abort_unless($context, 403);
        $snapshot = app(OperatorSettingsValues::class)->read($request->user(), $context);

        return Inertia::render('NusaNet/OperatorManagement/Settings', [
            'operator' => Operator::findOrFail($context->operatorId)->only('id', 'code', 'name'),
            'settings' => [...$snapshot, 'groups' => OperatorSettingsRegistry::GROUPS,
                'definitions' => array_values(app(OperatorSettingsRegistry::class)->definitions()),
                'allowedGroups' => app(ImpersonationContext::class)->session ? ['profile', 'billing'] : array_keys(OperatorSettingsRegistry::GROUPS),
                'canUpdate' => Gate::allows('update', [OperatorSetting::class, $context]),
                'canUpdatePaymentMethods' => Gate::allows('updatePaymentMethods', [OperatorSetting::class, $context])],
        ]);
    }

    public function update(Request $request, UpdateOperatorSettings $action): RedirectResponse
    {
        $context = app(RequestOperatorContext::class)->current;
        abort_unless($context, 403);
        $input = $request->isJson() ? $request->json()->all() : $request->request->all();
        unset($input['_token'], $input['_method']);
        try {
            $action->execute($request->user(), $context, $input);
        } catch (ValidationException $exception) {
            // Isian Inertia tetap pada komponen; nilai yang ditolak tidak masuk sesi.
            $request->replace([]);
            $request->query->replace([]);
            throw $exception;
        }

        return redirect()->route('tenant.settings.index', [], 303);
    }
}
