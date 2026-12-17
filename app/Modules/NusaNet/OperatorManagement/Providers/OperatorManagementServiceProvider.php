<?php

namespace App\Modules\NusaNet\OperatorManagement\Providers;

use App\Modules\NusaNet\OperatorManagement\Application\Actions\ActivateOperatorMemberships;
use App\Modules\NusaNet\OperatorManagement\Application\Actions\ProtectOperatorOwners;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\TenantSupportScope;
use App\Modules\NusaNet\OperatorManagement\Domain\Contracts\OperatorAccess;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\MembershipOperatorAccess;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\NusaNet\OperatorManagement\Policies\OperatorMembershipPolicy;
use App\Modules\NusaNet\OperatorManagement\Policies\OperatorPolicy;
use App\Modules\NusaNet\OperatorManagement\Policies\OperatorSettingsPolicy;
use App\Modules\System\Impersonation\Domain\ImpersonationScope;
use App\Modules\System\UserManagement\Domain\BeforeUserAccessChange;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class OperatorManagementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ImpersonationScope::class, TenantSupportScope::class);
        $this->app->bind(OperatorAccess::class, MembershipOperatorAccess::class);
        $this->app->scoped(RequestOperatorContext::class);
    }

    public function boot(): void
    {
        Gate::policy(OperatorSetting::class, OperatorSettingsPolicy::class);
        foreach (['view' => 'viewAny', 'update' => 'update', 'update_payment_methods' => 'updatePaymentMethods'] as $permission => $ability) {
            Gate::define('tenant.settings.'.$permission, fn (User $actor) => app(OperatorSettingsPolicy::class)->{$ability}($actor));
        }
        Gate::policy(Operator::class, OperatorPolicy::class);
        Gate::define('tenant.accounts.create', function (User $actor, string $operatorId) {
            if (app(OperatorPolicy::class)->create($actor)) {
                return true;
            }
            try {
                $ctx = app(ResolveOperatorContext::class)->resolve($actor, $operatorId);

                return app(OperatorMembershipPolicy::class)->manage($actor, $ctx);
            } catch (AuthorizationException) {
                return false;
            }
        });
        Gate::define('tenant.workspace.view', function (User $actor) {
            $context = app(RequestOperatorContext::class)->current;
            if (! $context) {
                return false;
            }
            try {
                app(ResolveOperatorContext::class)->authorize($actor, $context);

                return true;
            } catch (AuthorizationException) {
                return false;
            }
        });
        Event::listen(Verified::class, [ActivateOperatorMemberships::class, 'handle']);
        Gate::policy(OperatorMembership::class, OperatorMembershipPolicy::class);
        foreach (['view' => 'viewAny', 'manage' => 'manage'] as $name => $ability) {
            Gate::define('tenant.members.'.$name, fn (User $actor) => app(OperatorMembershipPolicy::class)->{$ability}($actor));
        }
        Event::listen(BeforeUserAccessChange::class, [ProtectOperatorOwners::class, 'handle']);
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');
    }
}
