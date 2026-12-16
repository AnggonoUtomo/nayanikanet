<?php

namespace App\Modules\System\UserManagement\Domain;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;

final readonly class BeforeUserAccessChange
{
    public function __construct(public User $user) {}
}
