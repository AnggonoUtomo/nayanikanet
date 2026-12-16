<?php

namespace App\Modules\NusaNet\OperatorManagement\Infrastructure\Seeders;

use App\Modules\NusaNet\OperatorManagement\Application\Actions\CreateOperator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Seeder;

class OperatorOnboardingSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new \LogicException('Pengisi akun contoh hanya untuk lokal.');
        }
        $path = storage_path('app/private/through-vs008/accounts.json');
        if (! is_file($path)) {
            throw new \LogicException('Siapkan akun privat sebelum pengisian contoh.');
        }
        $data = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        if (Operator::where('code', $data['operator']['code'])->exists()) {
            return;
        }
        $actor = User::where('is_active', true)->whereHas('roles', fn ($q) => $q->where('name', 'super-admin'))->firstOrFail();
        app(CreateOperator::class)->execute($actor, [...$data['operator'], 'owner_name' => $data['owner']['name'], 'owner_email' => $data['owner']['email'], 'password' => $data['owner']['password']]);
    }
}
