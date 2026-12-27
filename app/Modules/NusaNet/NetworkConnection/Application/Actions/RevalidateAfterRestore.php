<?php

namespace App\Modules\NusaNet\NetworkConnection\Application\Actions;

use App\Core\Support\DataRestoreHandler;
use Illuminate\Support\Facades\DB;

class RevalidateAfterRestore implements DataRestoreHandler
{
    public function execute(): void
    {
        DB::table('network_connections')->whereNotIn('status', ['DRAFT', 'DISABLED', 'REJECTED'])->update(['status' => 'DEGRADED', 'verified_at' => null, 'verification_id' => null, 'attempt_id' => null, 'revision' => DB::raw('revision+1'), 'updated_at' => now()->toIso8601String()]);
    }
}
