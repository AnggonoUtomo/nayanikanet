<?php

namespace App\Modules\NusaNet\LocalConnector\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ConnectorTransport
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->isSecure(), 403);
        abort_if(strlen($request->getContent()) > 16384, 413);
        abort_unless($request->isJson(), 415);
        try {
            $body = json_decode($request->getContent(), true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            abort(422);
        }
        abort_unless(is_array($body) && ! array_is_list($body), 422);

        return $next($request)->withHeaders(['Cache-Control' => 'private, no-store', 'Pragma' => 'no-cache']);
    }
}
