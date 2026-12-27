<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Queries;

use Illuminate\Support\Facades\DB;

class OperationsSummary
{
    public function pilotOptions(): array
    {
        return DB::table('operators')->where('status', 'ACTIVE')->orderBy('name')->limit(200)->get(['id', 'name'])->all();
    }

    public function lockPilot(string $id): void
    {
        abort_unless(DB::table('operators')->where('id', $id)->where('status', 'ACTIVE')->lockForUpdate()->first(['id']), 422);
    }

    /** Model baca internal; pemanggil wajib membatasi cakupan melalui Policy. */
    public function read(?string $operator): array
    {
        $q = DB::table('operators');

        return ['total' => (clone $q)->count(), 'active' => (clone $q)->where('status', 'ACTIVE')->count()];
    }
}
