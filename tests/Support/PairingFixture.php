<?php

namespace Tests\Support;

use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

class PairingFixture
{
    public static function cleanup(string $operator, array $actors): void
    {
        if (DB::selectOne('select current_database() name')->name !== 'nayanikanet_testing') {
            throw new \LogicException('Pembersihan hanya untuk database pengujian.');
        }
        DB::transaction(function () use ($operator, $actors) {
            foreach (['connector_job_attempts' => 'connector_attempt_history', 'connector_jobs' => 'connector_job_history'] as $table => $trigger) {
                DB::statement("ALTER TABLE $table DISABLE TRIGGER $trigger");
                DB::table($table)->where('operator_id', $operator)->delete();
                DB::statement("ALTER TABLE $table ENABLE TRIGGER $trigger");
            }
            DB::table('connector_requests')->where('operator_id', $operator)->delete();
            foreach (['connector_events' => 'connector_events_guard', 'connectors' => 'connectors_guard', 'connection_events' => 'connection_events_guard', 'connection_verifications' => 'connection_verifications_guard'] as $table => $trigger) {
                DB::statement("ALTER TABLE $table DISABLE TRIGGER $trigger");
                DB::table($table)->where('operator_id', $operator)->delete();
                DB::statement("ALTER TABLE $table ENABLE TRIGGER $trigger");
            }
            DB::table('connector_pairing_tokens')->where('operator_id', $operator)->delete();
            DB::statement('ALTER TABLE network_connections DISABLE TRIGGER network_connections_guard');
            DB::table('network_connections')->where('operator_id', $operator)->delete();
            DB::statement('ALTER TABLE network_connections ENABLE TRIGGER network_connections_guard');
            DB::table('audit_logs')->whereRaw("context::jsonb ->> 'operator_id' = ?", [$operator])->delete();
            DB::table('operator_memberships')->where('operator_id', $operator)->delete();
            DB::table('operators')->where('id', $operator)->delete();
            foreach ($actors as $actor) {
                User::findOrFail($actor)->forceDelete();
            }
        });
    }
}
