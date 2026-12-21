<?php

namespace App\Modules\NusaNet\CustomerAccess\Application\Actions;

use App\Modules\NusaNet\CustomerAccess\Application\Queries\CustomerAccountState;
use App\Modules\NusaNet\CustomerAccess\Domain\CustomerAccessInput;
use App\Modules\NusaNet\CustomerAccess\Infrastructure\Persistence\Models\CustomerAccount;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class CustomerAuthentication
{
    public function login(array $input): array
    {
        CustomerAccessInput::only($input, ['operator_code', 'customer_number', 'password', 'device_name']);
        foreach (['operator_code', 'customer_number'] as $key) {
            if (is_string($input[$key] ?? null)) {
                $input[$key] = strtoupper(trim($input[$key]));
            }
        }
        $data = validator($input, ['operator_code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9][A-Z0-9_-]*$/D'],
            'customer_number' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/D'],
            'password' => 'required|string|max:128', 'device_name' => ['required', 'string', 'max:80', 'not_regex:/[\x00-\x1f\x7f]/']], ['*' => 'Periksa kode operator, nomor pelanggan, kata sandi, dan nama perangkat.'])->validate();
        // Kerja hash tetap dilakukan bagi identitas yang tidak ditemukan, tanpa sandi baku tersimpan.
        $dummy = Hash::make(Str::random(48));
        $operator = Operator::where('code', $data['operator_code'])->first();
        $customer = $operator ? Customer::where('operator_id', $operator->id)->where('customer_number', $data['customer_number'])->first() : null;
        $account = $customer ? CustomerAccount::where('operator_id', $operator->id)->where('customer_id', $customer->id)->first() : null;
        $verified = Hash::check($data['password'], $account?->password ?? $dummy);
        if (! $verified || ! $account || ! $account->is_active || $customer->status !== 'ACTIVE' || $operator->status !== 'ACTIVE') {
            app(CustomerSecurityAudit::class)->record('customer_access.login_failed');
            throw new AuthenticationException;
        }

        return DB::transaction(function () use ($account, $data): array {
            $fresh = app(CustomerAccountState::class)->lock($account);
            if (! hash_equals($account->password, $fresh->password) || $account->revision !== $fresh->revision) {
                throw new AuthenticationException;
            }
            $expires = now()->addDay();
            $token = $fresh->createToken(trim($data['device_name']), ['customer:self:read'], $expires);
            app(CustomerSecurityAudit::class)->record('customer_access.login', $fresh);

            return ['token' => $token->plainTextToken, 'token_type' => 'Bearer', 'expires_at' => $expires->toIso8601String()];
        });
    }

    public function logout(CustomerAccount $account, PersonalAccessToken $token): void
    {
        DB::transaction(function () use ($account, $token): void {
            $fresh = app(CustomerAccountState::class)->lock($account);
            $fresh->tokens()->whereKey($token->id)->delete();
            app(CustomerSecurityAudit::class)->record('customer_access.logout', $fresh);
        });
    }

    public function password(CustomerAccount $account, PersonalAccessToken $token, array $input): void
    {
        CustomerAccessInput::only($input, ['current_password', 'password', 'password_confirmation']);
        $data = validator($input, ['current_password' => 'required|string|max:128', 'password' => CustomerAccessInput::password()], CustomerAccessInput::messages())->validate();
        DB::transaction(function () use ($account, $token, $data): void {
            $fresh = app(CustomerAccountState::class)->lock($account);
            abort_unless($fresh->tokens()->whereKey($token->id)->where('expires_at', '>', now())->exists(), 401);
            if (! Hash::check($data['current_password'], $fresh->password)) {
                throw ValidationException::withMessages(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
            }
            $fresh->forceFill(['password' => $data['password'], 'password_changed_at' => now(), 'revision' => $fresh->revision + 1])->save();
            $fresh->tokens()->delete();
            app(CustomerSecurityAudit::class)->record('customer_access.password_changed', $fresh);
        });
    }
}
