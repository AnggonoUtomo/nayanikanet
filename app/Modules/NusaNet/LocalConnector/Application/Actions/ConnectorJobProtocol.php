<?php

namespace App\Modules\NusaNet\LocalConnector\Application\Actions;

use App\Modules\NusaNet\LocalConnector\Application\Queries\ConnectorCondition;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\ConnectorJob;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConnectorJobProtocol
{
    private function current(ConnectorJob $j, Connector $c, NetworkConnection $p): bool
    {
        return $j->connector_revision === $c->revision && $j->profile_revision === $p->revision && app(ManageConnectorJobs::class)->actorAllowed($j);
    }

    private function offer(ConnectorJob $j): array
    {
        return $j->only('id', 'type', 'operator_id', 'network_connection_id', 'connector_id', 'profile_revision', 'connector_revision', 'lease_id') + ['acknowledged' => $j->acknowledged_at !== null, 'expires_at' => $j->expires_at->toIso8601String(), 'leased_until' => $j->leased_until->toIso8601String()];
    }

    private function expire(ConnectorJob $j): bool
    {
        if (! $j->expires_at->isPast() && ! ($j->leased_until?->isPast())) {
            return false;
        }
        $a = app(ManageConnectorJobs::class);
        $unknown = $j->acknowledged_at !== null;
        if ($j->lease_id) {
            DB::table('connector_job_attempts')->where('id', $j->lease_id)->whereNull('finished_at')->update(['status' => $unknown ? 'UNKNOWN' : 'EXPIRED', 'code' => $unknown ? 'EXECUTION_UNKNOWN' : 'LEASE_EXPIRED', 'finished_at' => now()->toIso8601String()]);
        }
        if ($unknown || $j->expires_at->isPast()) {
            $a->transition($j, $unknown ? 'VERIFYING' : 'FAILED', $unknown ? 'EXECUTION_UNKNOWN' : 'JOB_EXPIRED');
            $a->event($j, 'expired');

            return true;
        }
        $j->forceFill(['lease_id' => null, 'leased_until' => null]);
        $a->transition($j, 'PENDING', 'LEASE_EXPIRED');
        $a->event($j, 'lease_expired');

        return false;
    }

    public function execute(string $op, array $input, string $credential): array
    {
        return app(ConnectorRequests::class)->execute($op, $input, $credential, function (Connector $c, NetworkConnection $p, array $d, ?array $cached) use ($op) {
            $a = app(ManageConnectorJobs::class);
            if ($op === 'lease') {
                if ($cached) {
                    if (! $cached['job']) {
                        return $cached;
                    }
                    $j = ConnectorJob::where('connector_id', $c->id)->lockForUpdate()->find($cached['job']['id']);
                    abort_unless($j && in_array($j->status, ['VALIDATING', 'RUNNING'], true) && $j->lease_id === $cached['job']['lease_id'] && $j->leased_until->isFuture() && $j->expires_at->isFuture() && $this->current($j, $c, $p) && ConnectorCondition::allowsWrites($c), 409);

                    return $cached;
                }
                $j = ConnectorJob::where('connector_id', $c->id)->whereIn('status', ConnectorJob::OPEN)->lockForUpdate()->first();
                if (! $j) {
                    return ['job' => null];
                }
                if (! $this->current($j, $c, $p)) {
                    $a->transition($j, 'SUPERSEDED', 'DECISION_CHANGED');
                    $a->event($j, 'superseded');

                    return ['job' => null];
                }
                if ($j->status === 'VERIFYING') {
                    return ['job' => null];
                }
                if ($this->expire($j)) {
                    return ['job' => null];
                }
                // Diagnostik lokal bukan penulisan router; requireWritable tidak dilonggarkan.
                if (! ConnectorCondition::allowsWrites($c)) {
                    return ['job' => null];
                }
                if (! $j->lease_id) {
                    $lease = (string) Str::uuid();
                    $until = now()->addSeconds(60)->min($j->expires_at);
                    $j->forceFill(['lease_id' => $lease, 'leased_until' => $until, 'attempts' => $j->attempts + 1]);
                    $a->transition($j, 'VALIDATING', 'LEASED');
                    DB::table('connector_job_attempts')->insert(['id' => $lease, 'operator_id' => $j->operator_id, 'network_connection_id' => $j->network_connection_id, 'connector_id' => $c->id, 'job_id' => $j->id, 'sequence' => $j->attempts, 'status' => 'LEASED', 'created_at' => now()->toIso8601String(), 'leased_until' => $until->toIso8601String()]);
                    $a->event($j, 'leased');
                }

                return ['job' => $this->offer($j)];
            }
            $j = ConnectorJob::where('operator_id', $c->operator_id)->where('network_connection_id', $c->network_connection_id)->where('connector_id', $c->id)->lockForUpdate()->findOrFail($d['job_id']);
            abort_unless($j->lease_id === $d['lease_id'] && ! in_array($j->status, ['CANCELLED', 'SUPERSEDED'], true) && $this->current($j, $c, $p), 409);
            $hash = hash('sha256', ConnectorRequests::json($d));
            if ($op === 'result' && $j->result_hash) {
                abort_unless(hash_equals($j->result_hash, $hash), 409);

                return $cached ?? ['accepted' => true, 'job_id' => $j->id, 'state' => $j->status, 'code' => $j->code];
            }
            abort_unless(in_array($j->status, ['VALIDATING', 'RUNNING'], true), 409);
            if ($cached) {
                abort_unless($j->leased_until->isFuture() && $j->expires_at->isFuture(), 409);

                return $cached;
            }
            if ($this->expire($j)) {
                return ['accepted' => false, 'job_id' => $j->id, 'state' => $j->status, 'code' => $j->code];
            }
            // Peminjaman lama tetap ditolak setelah batas waktu.
            abort_unless($j->lease_id === $d['lease_id'] && $j->leased_until?->isFuture() && ConnectorCondition::allowsWrites($c), 409);
            if ($op === 'ack') {
                if (! $j->acknowledged_at) {
                    $j->acknowledged_at = now();
                    $a->transition($j, 'RUNNING', 'ACKNOWLEDGED');
                    DB::table('connector_job_attempts')->where('id', $j->lease_id)->update(['status' => 'ACKNOWLEDGED', 'acknowledged_at' => now()->toIso8601String()]);
                    $a->event($j, 'acknowledged');
                }
            } else {
                abort_unless($j->acknowledged_at && $j->status === 'RUNNING', 409);
                $state = match ($d['code']) {
                    'COMPLETED' => 'SUCCEEDED', 'EXECUTION_UNKNOWN' => 'VERIFYING', default => 'FAILED'
                };
                $j->forceFill(['result_hash' => $hash, 'observation' => $d['observation']]);
                $a->transition($j, $state, $d['code']);
                DB::table('connector_job_attempts')->where('id', $j->lease_id)->update(['status' => $d['code'] === 'EXECUTION_UNKNOWN' ? 'UNKNOWN' : 'FINISHED', 'finished_at' => now()->toIso8601String(), 'code' => $d['code']]);
                $a->event($j, 'result');
            }

            return ['accepted' => true, 'job_id' => $j->id, 'state' => $j->status, 'code' => $j->code];
        });
    }
}
