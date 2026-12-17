<?php

namespace App\Modules\NusaNet\Billing\Infrastructure\Seeders;

use App\Modules\NusaNet\Billing\Application\Actions\ManageInvoices;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use Illuminate\Database\Seeder;

class InvoiceDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Tagihan contoh hanya untuk lingkungan lokal/pengujian.');
        }
        foreach (['DEMO-NUSANET', 'PEMBANDING-NUSANET'] as $code) {
            $op = Operator::where('code', $code)->where('status', 'ACTIVE')->first();
            $owner = $op ? OperatorMembership::activeOwners($op->id)->with('user')->first()?->user : null;
            if (! $owner) {
                continue;
            }$ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
            app(ManageInvoices::class)->generate($owner, $ctx, ['period' => '2026-12', 'mode' => 'draft']);
        }
    }
}
