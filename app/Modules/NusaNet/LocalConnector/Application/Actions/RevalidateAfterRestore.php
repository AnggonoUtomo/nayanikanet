<?php

namespace App\Modules\NusaNet\LocalConnector\Application\Actions;

use App\Core\Support\DataRestoreHandler;
use Illuminate\Support\Facades\DB;

class RevalidateAfterRestore implements DataRestoreHandler
{
    public function execute(): void
    {
        DB::table('connectors')->whereNull('revoked_at')->update(['status' => 'REVOKED', 'revoked_at' => now()->toIso8601String(), 'revision' => DB::raw('revision+1')]);
        DB::table('connector_pairing_tokens')->whereNull('revoked_at')->whereNull('used_at')->update(['revoked_at' => now()->toIso8601String(), 'revision' => DB::raw('revision+1')]);
    }
}
