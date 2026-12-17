<?php

namespace App\Modules\NusaNet\Billing\Infrastructure\Seeders;

use App\Modules\NusaNet\Billing\Application\Actions\ManageInvoices;
use App\Modules\NusaNet\Billing\Application\Actions\ManagePayments;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Payment;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PaymentDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \LogicException('Pembayaran contoh hanya untuk lingkungan lokal/pengujian.');
        }
        foreach (['DEMO-NUSANET', 'PEMBANDING-NUSANET'] as $code) {
            $op = Operator::where('code', $code)->where('status', 'ACTIVE')->first();
            $owner = $op ? OperatorMembership::activeOwners($op->id)->with('user')->first()?->user : null;
            if (! $owner || Payment::where('operator_id', $op->id)->where('reference', 'CONTOH-VS013')->exists()) {
                continue;
            }
            $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
            $invoice = Invoice::where('operator_id', $op->id)->whereIn('status', ['UNPAID', 'PARTIAL'])->where('outstanding', '>=', 25000)->orderBy('period')->first();
            if (! $invoice) {
                $invoice = Invoice::where('operator_id', $op->id)->where('status', 'DRAFT')->where('total', '>=', 25000)->orderBy('period')->first();
                if (! $invoice) {
                    continue;
                }app(ManageInvoices::class)->transition($owner, $ctx, $invoice->id, ['action' => 'publish', 'revision' => $invoice->revision, 'reason' => 'Tagihan contoh VS013 lokal, bukan tagihan pelanggan nyata.']);
            }
            app(ManagePayments::class)->confirm($owner, $ctx, $invoice->id, ['amount' => 25000, 'method' => 'cash', 'paid_at' => CarbonImmutable::now($op->timezone)->toDateString(), 'reference' => 'CONTOH-VS013', 'idempotency_key' => (string) Str::uuid()]);
        }
    }
}
