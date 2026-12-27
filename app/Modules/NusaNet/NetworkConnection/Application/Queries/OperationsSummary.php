<?php

namespace App\Modules\NusaNet\NetworkConnection\Application\Queries;

use Illuminate\Support\Facades\DB;

class OperationsSummary
{
    /** Model baca internal; pemanggil wajib membatasi cakupan melalui Policy. */
    public function read(?string $operator): array
    {
        $q = DB::table('network_connections')->when($operator, fn ($q) => $q->where('operator_id', $operator));

        return ['total' => (clone $q)->count(), 'states' => (clone $q)->selectRaw('status, count(*) AS total')->groupBy('status')->pluck('total', 'status')->all()];
    }
}
