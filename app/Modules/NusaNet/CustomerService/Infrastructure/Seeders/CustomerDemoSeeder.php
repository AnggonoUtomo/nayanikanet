<?php

namespace App\Modules\NusaNet\CustomerService\Infrastructure\Seeders;

use App\Modules\NusaNet\CustomerService\Application\Actions\ManageCustomer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use Illuminate\Database\Seeder;

class CustomerDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Data contoh pelanggan hanya untuk lingkungan lokal/pengujian.');
        }
        foreach (['DEMO-NUSANET', 'PEMBANDING-NUSANET'] as $code) {
            $operator = Operator::where('code', $code)->where('status', 'ACTIVE')->first();
            $owner = $operator ? OperatorMembership::activeOwners($operator->id)->with('user')->first()?->user : null;
            if (! $owner) {
                continue;
            }
            $ctx = app(ResolveOperatorContext::class)->resolve($owner, $operator->id);
            foreach (['CONTOH-001' => 'Pelanggan Contoh Satu', 'CONTOH-002' => 'Pelanggan Contoh Dua'] as $number => $name) {
                if (! Customer::withTrashed()->where('operator_id', $operator->id)->where('customer_number', $number)->exists()) {
                    app(ManageCustomer::class)->create($owner, $ctx, ['number' => $number, 'name' => $name, 'phone' => '081234567890', 'notes' => 'Data contoh lokal. Bukan pelanggan nyata.', 'status' => 'ACTIVE']);
                }
            }
        }
    }
}
