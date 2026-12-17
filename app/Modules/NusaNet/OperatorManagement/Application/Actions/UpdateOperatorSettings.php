<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Actions;

use App\Modules\NusaNet\OperatorManagement\Application\Queries\OperatorSettingsValues;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorSettingsRegistry;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\System\Impersonation\Domain\ImpersonationContext;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateOperatorSettings
{
    public function execute(User $actor, OperatorContext $context, array $input): void
    {
        Gate::forUser($actor)->authorize('update', [OperatorSetting::class, $context]);
        validator($input, ['group' => 'required|string', 'version' => 'required|string|size:64', 'values' => 'required|array|min:1'], ['*' => 'Masukan pengaturan tidak sah.'])->validate();
        if (array_diff(array_keys($input), ['group', 'version', 'values'])) {
            throw ValidationException::withMessages(['group' => 'Atribut permintaan tidak dikenal.']);
        }
        DB::transaction(function () use ($actor, $context, $input): void {
            $support = app(ImpersonationContext::class);
            if ($support->session) {
                // Akhir sesi dan penulisan berserial pada baris sesi yang sama.
                ImpersonationSession::whereKey($support->session->id)->lockForUpdate()->firstOrFail();
                if (! in_array($input['group'], ['profile', 'billing'], true)) {
                    throw new AuthorizationException('Kelompok ini tidak dapat ditulis selama dukungan.');
                }
            }
            $lockedActor = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $operator = Operator::whereKey($context->operatorId)->lockForUpdate()->firstOrFail();
            Gate::forUser($lockedActor)->authorize('update', [OperatorSetting::class, $context]);
            if ($input['group'] === 'methods' || array_key_exists('payment.methods', $input['values'])) {
                Gate::forUser($lockedActor)->authorize('updatePaymentMethods', [OperatorSetting::class, $context]);
            }
            $snapshot = app(OperatorSettingsValues::class)->read($lockedActor, $context);
            if (! hash_equals($snapshot['version'], $input['version'])) {
                throw ValidationException::withMessages(['version' => 'Pengaturan telah berubah. Muat ulang sebelum menyimpan kembali.']);
            }
            $registry = app(OperatorSettingsRegistry::class);
            $patch = $registry->validate($input['group'], $snapshot['values'], $input['values']);
            $changes = [];
            foreach ($patch as $key => $value) {
                if ($snapshot['values'][$key] === $value) {
                    continue;
                }
                if (in_array($key, ['profile.name', 'profile.timezone'], true)) {
                    $operator->{substr($key, 8)} = $value;
                } else {
                    OperatorSetting::updateOrCreate(['operator_id' => $context->operatorId, 'key' => $key],
                        ['type' => $registry->definitions()[$key]['type'], 'value' => $value, 'updated_by' => $lockedActor->id]);
                }
                $changes[$key] = $value;
            }
            if ($changes) {
                $operator->forceFill(['revision' => (int) $operator->revision + 1])->save();
                app(RecordOperatorSettingsAudit::class)->execute($lockedActor, $context, array_intersect_key($snapshot['values'], $changes), $changes);
            }
        });
    }
}
