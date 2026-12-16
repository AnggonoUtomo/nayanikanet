<?php

namespace App\Modules\NusaNet\OperatorManagement\Http\Middleware;

use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireOperatorContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $state = app(RequestOperatorContext::class);
        $state->current = null;
        try {
            $routeOperator = $request->route('operator');
            $candidate = ($request->hasSession() ? $request->session()->get('current_operator_id') : null) ?? $routeOperator;
            $context = app(ResolveOperatorContext::class)->resolve($request->user(), $candidate);
            if ($routeOperator !== null && $routeOperator !== $context->operatorId) {
                throw new AuthorizationException('Operator rute tidak sesuai konteks.');
            }
            foreach (['operator_id', 'current_operator_id'] as $key) {
                foreach ([$request->query(), $request->isJson() ? $request->json()->all() : $request->request->all()] as $input) {
                    if (array_key_exists($key, $input) && $input[$key] !== $context->operatorId) {
                        throw new AuthorizationException('Operator permintaan tidak sesuai konteks.');
                    }
                }
            }
            if ($request->exists('role_key')) {
                throw new AuthorizationException('Peran tidak dapat ditentukan dari permintaan.');
            }
            $state->current = $context;
            $request->attributes->set('validated_operator_context', $context);

            return $next($request);
        } finally {
            $state->current = null;
        }
    }
}
