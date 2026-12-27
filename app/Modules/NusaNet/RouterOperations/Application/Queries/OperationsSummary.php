<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Queries;

use Illuminate\Support\Facades\DB;

class OperationsSummary
{
    /** Model baca internal; pemanggil wajib membatasi cakupan melalui Policy. */
    public function read(?string $operator): array
    {
        $q = DB::table('routers')->when($operator, fn ($q) => $q->where('operator_id', $operator));
        $summary = (clone $q)->selectRaw('count(*) AS total, max(observed_at) AS observed_at, count(*) FILTER (WHERE observed_at >= ?::timestamptz) AS fresh', [now()->subMinutes(5)->toIso8601String()])->first();

        return ['routers' => (int) $summary->total, 'observed_at' => $summary->observed_at, 'fresh' => (int) $summary->fresh,
            'states' => (clone $q)->selectRaw('status, count(*) AS total')->groupBy('status')->pluck('total', 'status')->all(),
            'jobs' => DB::table('network_jobs')->when($operator, fn ($q) => $q->where('operator_id', $operator))->selectRaw('status, count(*) AS total')->groupBy('status')->pluck('total', 'status')->all(), 'reachability' => 'UNKNOWN'];
    }
}
