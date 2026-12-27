<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Actions;

use App\Core\Support\DataRestoreHandler;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RevalidateAfterRestore implements DataRestoreHandler
{
    public function quiesce(): void
    {
        $until = DB::table('network_job_attempts')->whereNull('finished_at')->max('permit_until');
        if ($until) {
            $seconds = max(0, CarbonImmutable::parse($until)->addSeconds(10)->getTimestamp() - time());
            if ($seconds > 30) {
                throw new \RuntimeException('Izin jaringan belum aman untuk pemulihan.');
            }
            if ($seconds > 0) {
                usleep($seconds * 1000000);
            }
        }
    }

    public function execute(): void
    {
        DB::table('routers')->update(['status' => 'UNTESTED', 'observed_at' => null, 'observation_id' => null, 'latest_job_id' => null, 'revision' => DB::raw('revision+1')]);
        DB::table('network_jobs')->whereIn('status', ['PENDING', 'VALIDATING', 'RUNNING', 'VERIFYING', 'PENDING_CONNECTION'])->update(['status' => 'SUPERSEDED', 'code' => 'RESTORE_REVALIDATION', 'finished_at' => now()->toIso8601String()]);
        DB::table('network_decisions')->update(['observed' => null, 'observed_at' => null]);
        DB::table('router_read_jobs')->whereIn('status', ['PENDING', 'VALIDATING', 'RUNNING', 'VERIFYING'])->update(['status' => 'SUPERSEDED', 'code' => 'RESTORE_REVALIDATION', 'finished_at' => now()->toIso8601String()]);
    }
}
