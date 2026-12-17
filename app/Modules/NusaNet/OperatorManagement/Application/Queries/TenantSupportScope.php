<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Queries;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\System\Impersonation\Domain\ImpersonationScope;
use App\Modules\System\Impersonation\Policies\ImpersonationPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class TenantSupportScope implements ImpersonationScope
{
    public const WRITE_PERMISSION = 'platform.support.update_settings';

    public function targets(User $actor): array
    {
        if (! $this->available()) {
            return [];
        }

        return OperatorMembership::where('status', 'ACTIVE')->whereHas('operator', fn ($q) => $q->where('status', 'ACTIVE'))->whereHas('user', fn ($q) => $q->where('is_active', true))->with(['user.roles.permissions', 'user.permissions', 'operator'])->orderBy('operator_id')->orderBy('user_id')->get()
            ->filter(fn ($m) => $m->user && app(ImpersonationPolicy::class)->eligible($actor, $m->user))->take(200)->map(fn ($m) => ['id' => $m->user_id, 'name' => $m->user->name, 'operator_id' => $m->operator_id, 'operator_name' => $m->operator->name, 'operator_code' => $m->operator->code, 'role_key' => $m->role_key, 'role' => OperatorMembership::ROLES[$m->role_key]])->values()->all();
    }

    private function available(): bool
    {
        return app(ModuleAvailability::class)->active('nusanet.operator-management');
    }

    public function prepare(User $actor, User $target, array $input): array
    {
        if (! $this->available() || ! app(ImpersonationPolicy::class)->eligible($actor, $target)) {
            throw new AuthorizationException;
        }
        $op = Operator::whereKey($input['operator_id'])->lockForUpdate()->first();
        $m = $op?->status === 'ACTIVE' ? OperatorMembership::where('operator_id', $op->id)->where('user_id', $target->id)->where('status', 'ACTIVE')->first() : null;
        if (! $m) {
            throw new AuthorizationException('Target bukan anggota aktif operator tujuan.');
        }

        return ['operator_id' => $op->id, 'membership_id' => $m->id, 'role_key' => $m->role_key, 'membership_revision' => (int) $m->revision];
    }

    public function valid(User $actor, User $target, array $scope): bool
    {
        if (! $this->available() || ! app(ImpersonationPolicy::class)->eligible($actor, $target)) {
            return false;
        }
        if (! is_string($scope['operator_id'] ?? null) || ! is_string($scope['membership_id'] ?? null) || ! is_string($scope['role_key'] ?? null) || ! is_int($scope['membership_revision'] ?? null)) {
            return false;
        }

        return OperatorMembership::whereKey($scope['membership_id'])->where('operator_id', $scope['operator_id'])->where('user_id', $target->id)->where('status', 'ACTIVE')->where('role_key', $scope['role_key'])->where('revision', $scope['membership_revision'])->whereHas('operator', fn ($q) => $q->where('status', 'ACTIVE'))->exists();
    }

    public function details(array $scope): array
    {
        $op = Operator::find($scope['operator_id'] ?? null);

        return ['operator' => $op?->only('id', 'code', 'name'), 'role' => OperatorMembership::ROLES[$scope['role_key'] ?? ''] ?? 'Tidak tersedia'];
    }

    public function allowsWrite(User $actor, User $target, array $scope, string $ability, array $arguments = []): bool
    {
        $actor = User::find($actor->id);
        $target = User::find($target->id);
        if (! $actor || ! $target) {
            return false;
        }
        if (($scope['mode'] ?? null) !== 'controlled_write' || ! $actor->can(self::WRITE_PERMISSION) || ! in_array($scope['role_key'] ?? null, ['owner', 'admin'], true) || ! $this->valid($actor, $target, $scope)) {
            return false;
        }

        return $ability === 'tenant.settings.update' || ($ability === 'update' && (($arguments[0] ?? null) === OperatorSetting::class || ($arguments[0] ?? null) instanceof OperatorSetting));
    }
}
