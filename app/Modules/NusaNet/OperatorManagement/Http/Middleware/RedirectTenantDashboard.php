<?php

namespace App\Modules\NusaNet\OperatorManagement\Http\Middleware;

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use Closure;
use Illuminate\Http\Request;

class RedirectTenantDashboard
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->routeIs('dashboard') && $request->user() && ! $request->user()->hasAnyRole(['super-system', 'super-admin']) && OperatorMembership::where('user_id', $request->user()->id)->exists()) {
            return to_route(app(ImpersonationContext::class)->session ? 'tenant.dashboard' : 'tenant.select');
        }

        return $next($request);
    }
}
