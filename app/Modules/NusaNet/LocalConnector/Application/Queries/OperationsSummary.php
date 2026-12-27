<?php

namespace App\Modules\NusaNet\LocalConnector\Application\Queries;

use Illuminate\Support\Facades\DB;

class OperationsSummary
{
    /** Model baca internal; pemanggil wajib membatasi cakupan melalui Policy. */
    public function read(?string $operator): array
    {
        $q = DB::table('connectors')->when($operator, fn ($q) => $q->where('operator_id', $operator));

        return ['total' => (clone $q)->count(), 'recent' => (clone $q)->whereNull('revoked_at')->where('last_seen_at', '>=', now()->subMinutes(5))->count()];
    }
}
