<?php

namespace App\Modules\System\Impersonation\Infrastructure;

use App\Modules\System\Impersonation\Domain\ImpersonationScope;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class DenyImpersonationScope implements ImpersonationScope
{
    public function targets(User $actor): array
    {
        return [];
    }

    public function prepare(User $actor, User $target, array $input): array
    {
        throw new AuthorizationException('Cakupan dukungan tidak tersedia.');
    }

    public function valid(User $actor, User $target, array $scope): bool
    {
        return false;
    }

    public function details(array $scope): array
    {
        return [];
    }

    public function allowsWrite(User $actor, User $target, array $scope, string $ability, array $arguments = []): bool
    {
        return false;
    }
}
