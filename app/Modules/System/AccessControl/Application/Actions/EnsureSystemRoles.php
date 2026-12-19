<?php

namespace App\Modules\System\AccessControl\Application\Actions;

use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;

class EnsureSystemRoles
{
    public function execute(): void
    {
        foreach (AccessRules::RESERVED as $name) {
            Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        $system = Role::where('name', AccessRules::SYSTEM)->where('guard_name', 'web')->firstOrFail();
        $system->givePermissionTo(app(PermissionRegistry::class)->registeredIds());
        Role::where('name', AccessRules::ADMIN)->where('guard_name', 'web')->firstOrFail()->givePermissionTo(Permission::where('guard_name', 'web')->whereIn('name', array_keys(app(PermissionRegistry::class)->definitions()))->where(fn ($q) => $q->where('name', 'like', 'platform.operators.%')->orWhere('name', 'like', 'platform.support.%')->orWhere('name', 'like', 'platform.network-connections.%')->orWhere('name', 'like', 'platform.connectors.%'))->pluck('id')->all());
    }
}
