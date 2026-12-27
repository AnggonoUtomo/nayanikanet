<?php

namespace App\Modules\NusaNet\Billing\Application\Queries;

use Illuminate\Support\Facades\DB;

class OperationsSummary
{
    /** Model baca internal; pemanggil wajib membatasi cakupan melalui Policy. */
    public function read(?string $operator): array
    {
        $q = DB::table('invoices')->when($operator, fn ($q) => $q->where('operator_id', $operator));

        return ['invoice_count' => (clone $q)->count(), 'total' => (int) (clone $q)->whereNotIn('status', ['DRAFT', 'VOID'])->sum('total'), 'outstanding' => (int) (clone $q)->whereIn('status', ['UNPAID', 'PARTIAL'])->sum('outstanding'),
            'paid' => (int) DB::table('payments')->when($operator, fn ($q) => $q->where('operator_id', $operator))->where('status', 'CONFIRMED')->sum('amount')];
    }
}
