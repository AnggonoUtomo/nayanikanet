<?php

namespace App\Modules\NusaNet\OperatorManagement\Infrastructure\Seeders;

use App\Modules\NusaNet\OperatorManagement\Application\Actions\CreateOperator;
use App\Modules\NusaNet\OperatorManagement\Application\Actions\ManageOperatorMembership;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Seeder;

class OperatorStaffSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new \LogicException('Pengisi akun staf hanya untuk lokal.');
        }
        $data = json_decode(file_get_contents(storage_path('app/private/through-vs008/accounts.json')), true, flags: JSON_THROW_ON_ERROR);
        $operator = Operator::where('code', $data['operator']['code'])->firstOrFail();
        $owner = User::where('email', $data['owner']['email'])->firstOrFail();
        $ctx = app(ResolveOperatorContext::class)->resolve($owner, $operator->id);
        foreach (['admin', 'cashier', 'network-admin'] as $role) {
            $account = $data[$role];
            $existing = User::where('email', $account['email'])->first();
            if ($existing && OperatorMembership::where('operator_id', $operator->id)->where('user_id', $existing->id)->exists()) {
                continue;
            }
            app(ManageOperatorMembership::class)->create($owner, $ctx, ['mode' => 'new', ...$account, 'role' => $role]);
        }
        if (! Operator::where('code', 'PEMBANDING-NUSANET')->exists()) {
            $actor = User::where('is_active', true)->whereHas('roles', fn ($q) => $q->where('name', 'super-admin'))->firstOrFail();
            $account = $data['second_owner'];
            app(CreateOperator::class)->execute($actor, ['code' => 'PEMBANDING-NUSANET', 'name' => 'Operator Pembanding NusaNet', 'timezone' => 'Asia/Jakarta', 'owner_name' => $account['name'], 'owner_email' => $account['email'], 'password' => $account['password']]);
        }
    }
}
