<?php

namespace App\Modules\NusaNet\ReportingOperations\Http\Web;

use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\ReportingOperations\Application\Actions\RecordPilotReview;
use App\Modules\NusaNet\ReportingOperations\Application\Queries\OperationsOverview;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OperationsController
{
    public function platform(Request $request, OperationsOverview $query)
    {
        return Inertia::render('NusaNet/Operations/Index', ['overview' => $query->read($request->user(), null), 'scope' => 'platform']);
    }

    public function tenant(Request $request, OperationsOverview $query)
    {
        return Inertia::render('NusaNet/Operations/Index', ['overview' => $query->read($request->user(), app(RequestOperatorContext::class)->current), 'scope' => 'tenant']);
    }

    public function platformReview(Request $request, RecordPilotReview $action)
    {
        $action->execute($request->user(), null, $request->all());

        return to_route('platform.operations.index')->with('success', 'Keputusan kesiapan dicatat.');
    }

    public function tenantReview(Request $request, RecordPilotReview $action)
    {
        $action->execute($request->user(), app(RequestOperatorContext::class)->current, $request->all());

        return to_route('tenant.operations.index')->with('success', 'Keputusan kesiapan operator dicatat.');
    }
}
