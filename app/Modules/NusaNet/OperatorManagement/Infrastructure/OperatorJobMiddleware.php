<?php

namespace App\Modules\NusaNet\OperatorManagement\Infrastructure;

use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\Contracts\OperatorScopedJob;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;

class OperatorJobMiddleware
{
    public function handle(OperatorScopedJob $job, Closure $next): mixed
    {
        $state = app(RequestOperatorContext::class);
        $state->current = null;
        try {
            $actor = User::find($job->actorId());
            if (! $actor) {
                throw new AuthorizationException('Pelaku pekerjaan tidak tersedia.');
            }
            $state->current = app(ResolveOperatorContext::class)->resolve($actor, $job->operatorId());

            return $next($job);
        } finally {
            $state->current = null;
        }
    }
}
