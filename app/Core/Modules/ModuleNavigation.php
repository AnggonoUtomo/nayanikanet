<?php

namespace App\Core\Modules;

use App\Core\ApplicationShell\Application\Queries\UiAuthorization;
use App\Core\Features\ModuleAvailability;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class ModuleNavigation
{
    public function for(User $user): array
    {
        $availability = app(ModuleAvailability::class);
        $permissions = app(UiAuthorization::class)->for($user);
        $system = AccessRules::system($user) && ! $user->needsEmailVerification() && ! app(ImpersonationContext::class)->session;
        $items = [];
        foreach ($availability->manifests() as $key => $manifest) {
            if (! $availability->active($key)) {
                continue;
            }
            foreach ($manifest['navigation'] as $nav) {
                if (! Route::has($nav['route']) || ! in_array($nav['permission'], $permissions, true)
                    || (($nav['outside_impersonation'] ?? false) && app(ImpersonationContext::class)->session)
                    || (! $system && isset($nav['ability']) && ! Gate::forUser($user)->allows($nav['ability'], $nav['subject'] ?? []))) {
                    continue;
                }
                $items[] = $nav;
            }
        }
        usort($items, fn ($a, $b) => [($a['order'] ?? 1000), $a['route']] <=> [($b['order'] ?? 1000), $b['route']]);

        return array_map(fn ($n) => array_intersect_key($n, array_flip(['route', 'label', 'icon', 'group', 'permission'])), $items);
    }
}
