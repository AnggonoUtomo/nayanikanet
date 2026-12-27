<?php

namespace App\Core\ApplicationShell\Application\Queries;

use App\Core\Modules\ModuleCatalog;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\NusaNetUiAuthorization;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\AuditLog\Infrastructure\Persistence\Models\AuditLog;
use App\Modules\System\GlobalSettings\Infrastructure\Persistence\Models\GlobalSetting;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\LoginLog\Infrastructure\Persistence\Models\LoginLog;
use App\Modules\System\SystemHealth\Application\Queries\SystemDiagnostics;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;

class UiAuthorization
{
    /** @return list<string> */
    public function for(?User $actor): array
    {
        $state = app(RequestOperatorContext::class);
        $ctx = $state->current;
        $request = request();
        // NUSACORE-DELTA: hanya petunjuk UI pada satu GET yang telah divalidasi.
        if (! $actor || ! $ctx || ! $request->isMethod('GET') || $request->attributes->get('validated_operator_context') !== $ctx || app(ImpersonationContext::class)->session) {
            return $this->calculate($actor);
        }
        $key = 'nusanet.ui-permissions:'.$actor->id.':'.$ctx->operatorId.':'.$ctx->roleKey;
        if ($request->attributes->has($key)) {
            return $request->attributes->get($key);
        }
        app(ResolveOperatorContext::class)->authorize($actor, $ctx);
        $previous = $state->uiReadContext;
        try {
            $state->uiReadContext = $ctx;
            $result = $this->calculate($actor);
            $request->attributes->set($key, $result);

            return $result;
        } finally {
            $state->uiReadContext = $previous;
        }
    }

    private function calculate(?User $actor): array
    {
        if (! $actor || ! $actor->is_active || $actor->trashed()) {
            return [];
        }

        $permissions = array_keys(app(PermissionRegistry::class)->definitions());

        $context = app(ImpersonationContext::class);
        if (AccessRules::system($actor) && ! $context->session && ! $actor->needsEmailVerification()) {
            sort($permissions);

            return $permissions;
        }
        $hasOperatorContext = $this->hasOperatorContext($actor);
        $domain = app(NusaNetUiAuthorization::class);

        return collect($permissions)->unique()->filter(fn (string $permission) => (! str_starts_with($permission, 'tenant.') || ($hasOperatorContext && $domain->allows($actor, app(RequestOperatorContext::class)->current, $permission)))
                && (! str_starts_with($permission, 'platform.') || $domain->allows($actor, null, $permission))
                && (! $context->session || ($permission !== 'system.tokens.view' && (str_ends_with($permission, '.view') || str_ends_with($permission, '.view_sensitive') || ($permission === 'tenant.settings.update' && $context->allowsWrite('tenant.settings.update')) || ($permission === 'system.notifications.bulk_read' && $context->writableNotifications())))) && Gate::forUser($actor)->allows($permission)
                && match ($permission) {
                    'system.modules.view' => Gate::forUser($actor)->allows('viewAny', ModuleCatalog::class),
                    'system.health.view' => Gate::forUser($actor)->allows('viewAny', SystemDiagnostics::class),
                    'system.impersonation.start' => Gate::forUser($actor)->allows('viewAny', ImpersonationSession::class),
                    'system.audit.view' => Gate::forUser($actor)->allows('viewAny', AuditLog::class),
                    'system.audit.export' => Gate::forUser($actor)->allows('export', AuditLog::class),
                    'system.login_logs.view' => Gate::forUser($actor)->allows('viewAny', LoginLog::class),
                    'system.login_logs.view_sensitive' => Gate::forUser($actor)->allows('viewSensitive', LoginLog::class),
                    'system.login_logs.export' => Gate::forUser($actor)->allows('export', LoginLog::class),
                    'system.users.export' => Gate::forUser($actor)->allows('export', User::class),
                    'system.notifications.export' => Gate::forUser($actor)->allows('export', DatabaseNotification::class),
                    'system.settings.view' => Gate::forUser($actor)->allows('viewAny', GlobalSetting::class),
                    'system.features.update' => Gate::forUser($actor)->allows('updateFeatures', GlobalSetting::class),
                    'system.settings.update' => Gate::forUser($actor)->allows('update', GlobalSetting::class),
                    default => true,
                })
            ->sort()->values()->all();
    }

    private function hasOperatorContext(User $actor): bool
    {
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
    }
}
