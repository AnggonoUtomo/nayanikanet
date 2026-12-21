<?php

namespace App\Core\ApplicationShell\Http\Middleware;

use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ShareGuideOperatorContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $candidate = $request->session()->get('current_operator_id');
        $request->attributes->remove('validated_operator_context');
        if ($candidate !== null) {
            try {
                $context = app(ResolveOperatorContext::class)->resolve($request->user(), $candidate);
                $request->attributes->set('validated_operator_context', $context);
            } catch (AuthorizationException) {
                // Panduan tetap boleh dibaca; menu operator yang tidak lagi sah tetap tersembunyi.
            }
        }

        return $next($request);
    }
}
