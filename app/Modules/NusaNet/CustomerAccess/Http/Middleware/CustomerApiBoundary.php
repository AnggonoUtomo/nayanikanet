<?php

namespace App\Modules\NusaNet\CustomerAccess\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomerApiBoundary
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(strlen($request->getContent()) > 16384, 413);
        if (! $request->isMethod('GET')) {
            abort_unless($request->isJson(), 415);
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
