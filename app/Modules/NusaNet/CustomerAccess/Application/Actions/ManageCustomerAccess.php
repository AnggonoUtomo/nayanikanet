<?php

namespace App\Modules\NusaNet\CustomerAccess\Application\Actions;

use App\Modules\NusaNet\CustomerAccess\Domain\CustomerAccessInput;
use App\Modules\NusaNet\CustomerAccess\Infrastructure\Persistence\Models\CustomerAccount;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ManageCustomerAccess
{
    public function execute(User $actor, OperatorContext $context, string $customerId, array $input): CustomerAccount
    {
        Gate::forUser($actor)->authorize('tenant.customer-access.manage', [$context]);
        CustomerAccessInput::only($input, ['action', 'revision', 'password', 'password_confirmation']);
        $data = validator($input, ['action' => 'required|in:enable,reset,disable', 'revision' => 'required|integer|min:0',
            ...(($input['action'] ?? '') !== 'disable' ? ['password' => CustomerAccessInput::password()] : [])], CustomerAccessInput::messages())->validate();

        return DB::transaction(function () use ($actor, $context, $customerId, $data): CustomerAccount {
            Operator::whereKey($context->operatorId)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('tenant.customer-access.manage', [$context]);
            $customer = Customer::where('operator_id', $context->operatorId)->whereKey($customerId)->lockForUpdate()->firstOrFail();
            $account = CustomerAccount::where('operator_id', $context->operatorId)->where('customer_id', $customer->id)->lockForUpdate()->first();
            if ((int) $data['revision'] !== ($account?->revision ?? 0)) {
                throw ValidationException::withMessages(['revision' => 'Akses pelanggan berubah. Muat ulang sebelum menyimpan.']);
            }
            if ($data['action'] !== 'enable' && ! $account) {
                throw ValidationException::withMessages(['action' => 'Akun pelanggan belum dibuat.']);
            }
            if ($data['action'] !== 'disable' && $customer->status !== 'ACTIVE') {
                throw ValidationException::withMessages(['action' => 'Hanya pelanggan aktif dapat diberi akses.']);
            }
            $account ??= new CustomerAccount(['operator_id' => $context->operatorId, 'customer_id' => $customer->id]);
            if ($account->exists) {
                $account->tokens()->delete();
                $account->revision++;
            }
            if ($data['action'] === 'disable') {
                $account->is_active = false;
            } else {
                if ($data['action'] === 'reset' && ! $account->is_active) {
                    throw ValidationException::withMessages(['action' => 'Aktifkan akses terlebih dahulu.']);
                }
                $account->forceFill(['is_active' => true, 'password' => $data['password'], 'password_changed_at' => now()]);
            }
            $account->save();
            app(CustomerSecurityAudit::class)->record('customer_access.'.$data['action'], $account, $actor);

            return $account;
        });
    }
}
