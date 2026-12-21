<?php

namespace App\Modules\NusaNet\CustomerAccess\Http\Middleware;

use App\Modules\NusaNet\CustomerAccess\Application\Queries\CustomerAccountState;
use App\Modules\NusaNet\CustomerAccess\Infrastructure\Persistence\Models\CustomerAccount;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class RequireCustomerAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = $request->user();
        if (! $account instanceof CustomerAccount || ! ($token = $account->currentAccessToken()) instanceof PersonalAccessToken || ! $token->expires_at) {
            throw new AuthenticationException;
        }
        abort_unless(in_array('customer:self:read', $token->abilities, true) && ! in_array('*', $token->abilities, true), 403);
        $fresh = CustomerAccount::find($account->id);
        if (! $fresh) {
            throw new AuthenticationException;
        }
        $request->attributes->set('customer_read_scope', app(CustomerAccountState::class)->scope($fresh));

        return $next($request);
    }
}
