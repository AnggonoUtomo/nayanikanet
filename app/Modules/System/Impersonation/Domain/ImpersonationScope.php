<?php

namespace App\Modules\System\Impersonation\Domain;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

interface ImpersonationScope
{
    public function targets(User $actor): array;

    public function prepare(User $actor, User $target, array $input): array;

    public function valid(User $actor, User $target, array $scope): bool;

    public function details(array $scope): array;

    public function allowsWrite(User $actor, User $target, array $scope, string $ability, array $arguments = []): bool;
}
