<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Actions;

use App\Modules\NusaNet\LocalConnector\Application\Actions\ConnectorRequests;
use App\Modules\NusaNet\RouterOperations\Infrastructure\NetworkJobRunner;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJob;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJobAttempt;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use Illuminate\Support\Facades\Validator;

class NetworkJobProtocol
{
    public function execute(string $op, array $input, string $credential): array
    {
        return app(ConnectorRequests::class)->execute('network-'.$op, $input, $credential, function ($c, $p, $d, $cached) use ($op) {
            $query = NetworkJob::where('operator_id', $c->operator_id)->where('network_connection_id', $p->id)->where('connector_id', $c->id)->where('transport', 'local_connector');
            $j = $op === 'lease' ? ($cached ? null : $query->whereIn('status', ['PENDING', 'VALIDATING', 'RUNNING'])->orderBy('created_at')->first()) : $query->findOrFail($d['job_id']);
            // Respons sewa/izin yang pernah diberikan tidak boleh dipakai ulang untuk menulis.
            if ($cached) {
                return $op === 'lease' ? [...$cached, 'job' => null] : ($op === 'ack' ? [...$cached, 'accepted' => false, 'job_id' => $d['job_id'], 'state' => $j->status, 'code' => 'PERMIT_ALREADY_ISSUED'] : $cached);
            }
            if (! $j) {
                return ['job' => null];
            }
            $j = NetworkJob::lockForUpdate()->findOrFail($j->id);
            $jobs = app(NetworkJobs::class);
            if ($op === 'lease') {
                $a = $jobs->lease($j, $p, $c, null);
                if (! $a) {
                    return ['job' => null];
                }$r = Router::where('operator_id', $c->operator_id)->findOrFail($j->router_id);

                return ['job' => ['id' => $j->id, 'type' => 'NETWORK_OPERATION', 'operator_id' => $j->operator_id, 'network_connection_id' => $j->network_connection_id, 'connector_id' => $j->connector_id, 'router_id' => $j->router_id, 'router_revision' => $j->snapshot['router_revision'], 'profile_revision' => $j->snapshot['profile_revision'], 'connector_revision' => $j->snapshot['connector_revision'], 'decision_revision' => $j->decision_revision, 'account_id' => $j->network_account_id, 'reference' => $r->reference, 'phase' => $j->phase, 'target' => array_diff_key($j->snapshot['target'], ['disabled' => true]), 'lease_id' => $a->lease_id, 'leased_until' => $a->leased_until->toIso8601String(), 'expires_at' => $j->expires_at->toIso8601String(), 'acknowledged' => false]];
            }
            $a = NetworkJobAttempt::where('operator_id', $c->operator_id)->where('network_job_id', $j->id)->where('lease_id', $d['lease_id'])->lockForUpdate()->firstOrFail();
            if ($op === 'ack') {
                $ok = $jobs->acknowledge($j, $a, $p, $c, null);

                return ['accepted' => $ok, 'job_id' => $j->id, 'state' => $j->fresh()->status, 'permit_until' => $ok ? $a->fresh()->permit_until->toIso8601String() : null];
            }
            $jobs->accept($j, $a, $d['result'], $p, $c, null);

            return ['accepted' => true, 'job_id' => $j->id, 'state' => $j->fresh()->status];
        }, function ($raw) use ($op) {
            $keys = $op === 'lease' ? [] : ($op === 'ack' ? ['job_id', 'lease_id'] : ['job_id', 'lease_id', 'result']);
            abort_unless(array_diff(array_keys($raw), $keys) === [], 422);
            if ($op === 'lease') {
                return [];
            }
            $d = Validator::make($raw, ['job_id' => 'required|ulid', 'lease_id' => 'required|uuid', ...($op === 'result' ? ['result' => 'required|array'] : [])])->validate();
            if ($op === 'result') {
                abort_unless(array_diff(array_keys($d['result']), ['code', 'before', 'after', 'write_attempted']) === [], 422);
                $d['result'] = app(NetworkJobRunner::class)->normalize($d['result']);
            }

return $d;
        });
    }
}
