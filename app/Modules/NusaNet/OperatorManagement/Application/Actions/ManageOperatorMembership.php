<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Actions;

use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\OperatorManagement\Policies\OperatorMembershipPolicy;
use App\Modules\System\AccessControl\Domain\AccessRules;
use App\Modules\System\Identity\Application\Actions\SendAccountVerification;
use App\Modules\System\Identity\Domain\PasswordRules;
use App\Modules\System\UserManagement\Application\Actions\MutateUser;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ManageOperatorMembership
{
    public function version(OperatorMembership $m): string
    {
        return hash('sha256', $m->id.'|'.$m->role_key.'|'.$m->status.'|'.(int) $m->revision);
    }

    private function lock(User $actor, OperatorContext $context): void
    {
        AccessRules::lockAdministrators();
        Operator::whereKey($context->operatorId)->lockForUpdate()->firstOrFail();
        Gate::forUser($actor)->authorize('manage', [OperatorMembership::class, $context]);
    }

    public function create(User $actor, OperatorContext $context, array $input): OperatorMembership
    {
        Gate::forUser($actor)->authorize('manage', [OperatorMembership::class, $context]);
        if (array_diff(array_keys($input), ['mode', 'email', 'name', 'password', 'role'])) {
            throw ValidationException::withMessages(['form' => 'Kolom keanggotaan tidak dikenal.']);
        }
        if (is_string($input['email'] ?? null)) {
            $input['email'] = mb_strtolower(trim($input['email']));
        }
        $data = Validator::make($input, ['mode' => 'required|in:new,existing', 'email' => 'required|email|max:255', 'role' => 'required|in:owner,admin,cashier,network-admin', 'name' => 'exclude_unless:mode,new|required|string|max:255', 'password' => ['exclude_unless:mode,new', ...PasswordRules::rules()]], ['required' => 'Kolom :attribute wajib diisi.', 'in' => 'Pilihan :attribute tidak tersedia.'])->validate();
        try {
            return DB::transaction(function () use ($actor, $context, $data) {
                $this->lock($actor, $context);
                if (! app(OperatorMembershipPolicy::class)->canAssign($actor, $context, $data['role'])) {
                    throw new AuthorizationException;
                }
                if ($data['mode'] === 'new') {
                    $target = app(MutateUser::class)->createForOperator($actor, ['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']], $context->operatorId);
                } else {
                    $target = User::where('email', $data['email'])->first();
                    if (! $target?->is_active || ! $target->hasVerifiedEmail() || $target->hasAnyRole(AccessRules::RESERVED)) {
                        throw ValidationException::withMessages(['email' => 'Akun harus aktif, terverifikasi dan bukan akun platform.']);
                    }
                }
                $m = OperatorMembership::create(['operator_id' => $context->operatorId, 'user_id' => $target->id, 'role_key' => $data['role'], 'status' => $target->hasVerifiedEmail() ? 'ACTIVE' : 'PENDING_ACTIVATION']);
                app(RecordOperatorAudit::class)->execute($actor, $context->operatorId, 'operator.membership.created', [], ['membership_id' => $m->id, 'user_id' => $target->id, 'role_key' => $m->role_key, 'status' => $m->status]);

                return $m;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Pengguna sudah menjadi anggota operator ini.']);
        }
    }

    public function update(User $actor, OperatorContext $context, string $id, array $input): void
    {
        if (array_diff(array_keys($input), ['role', 'status', 'version'])) {
            throw ValidationException::withMessages(['form' => 'Kolom perubahan tidak dikenal.']);
        }
        $data = Validator::make($input, ['role' => 'required|in:owner,admin,cashier,network-admin', 'status' => 'required|in:ACTIVE,SUSPENDED', 'version' => 'required|string|size:64'], ['required' => 'Kolom :attribute wajib diisi.', 'in' => 'Pilihan :attribute tidak tersedia.'])->validate();
        DB::transaction(function () use ($actor, $context, $id, $data) {
            $this->lock($actor, $context);
            $m = OperatorMembership::where('operator_id', $context->operatorId)->whereKey($id)->lockForUpdate()->firstOrFail();
            if (! app(OperatorMembershipPolicy::class)->canAssign($actor, $context, $data['role'], $m->role_key, $m->user_id)) {
                throw new AuthorizationException;
            }
            if (! hash_equals($this->version($m), $data['version'])) {
                throw ValidationException::withMessages(['version' => 'Keanggotaan berubah. Muat ulang sebelum menyimpan.']);
            }
            if ($data['status'] === 'ACTIVE' && (! $m->user?->is_active || ! $m->user->hasVerifiedEmail())) {
                throw ValidationException::withMessages(['status' => 'Akun harus aktif dan email terverifikasi.']);
            }
            if ($m->role_key === 'owner' && $m->status === 'ACTIVE' && ($data['role'] !== 'owner' || $data['status'] !== 'ACTIVE') && ! OperatorMembership::activeOwners($context->operatorId)->whereKeyNot($m->id)->exists()) {
                throw ValidationException::withMessages(['role' => 'Owner aktif terakhir tidak dapat diubah atau dinonaktifkan.']);
            }
            $before = $m->only('role_key', 'status');
            $m->fill(['role_key' => $data['role'], 'status' => $data['status']]);
            if (! $m->isDirty()) {
                return;
            }$m->save();
            app(RecordOperatorAudit::class)->execute($actor, $context->operatorId, 'operator.membership.updated', $before, [...$m->only('role_key', 'status'), 'membership_id' => $m->id]);
        });
    }

    public function resend(User $actor, OperatorContext $context, string $id): void
    {
        Gate::forUser($actor)->authorize('manage', [OperatorMembership::class, $context]);
        $m = OperatorMembership::where('operator_id', $context->operatorId)->findOrFail($id);
        abort_unless(app(OperatorMembershipPolicy::class)->canAssign($actor, $context, $m->role_key, $m->role_key, $m->user_id), 403);
        $user = $m->user;
        if (! $user?->is_active || ! $user->needsEmailVerification()) {
            throw ValidationException::withMessages(['activation' => 'Akun tidak memerlukan aktivasi atau tidak aktif.']);
        }
        if (! app(SendAccountVerification::class)->execute($user)) {
            throw ValidationException::withMessages(['activation' => 'Email belum terkirim. Periksa layanan email lalu coba kembali.']);
        }
        app(RecordOperatorAudit::class)->execute($actor, $context->operatorId, 'operator.membership.activation.resent', [], ['membership_id' => $m->id]);
    }
}
