<?php

namespace App\Modules\NusaNet\CustomerService\Application\Queries;

use Illuminate\Support\Facades\DB;

class OperationsSummary
{
    /** Model baca internal; pemanggil wajib membatasi cakupan melalui Policy. */
    public function read(?string $operator): array
    {
        $q = DB::table('customers')->whereNull('deleted_at')->when($operator, fn ($q) => $q->where('operator_id', $operator));

        return ['total' => (clone $q)->count(), 'active' => (clone $q)->where('status', 'ACTIVE')->count()];
    }
}
