<?php

namespace App\Modules\NusaNet\RouterOperations\Infrastructure;

use App\Modules\NusaNet\NetworkConnection\Infrastructure\RunsRouterProcess;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJob;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJobAttempt;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkWriteAccess;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use Carbon\CarbonImmutable;

class NetworkJobRunner
{
    use RunsRouterProcess;

    public function run(NetworkJob $j, NetworkJobAttempt $a): array
    {
        $r = Router::where('operator_id', $j->operator_id)->findOrFail($j->router_id);
        $access = NetworkWriteAccess::where('operator_id', $j->operator_id)->where('router_id', $r->id)->firstOrFail();
        $entry = app(NetworkWriterRegistry::class)->target($access->writer_key, $r);
        abort_unless(hash_equals($entry['hash'], $access->target_hash) && $access->revision === ($j->snapshot['writer']['revision'] ?? null) && $a->permit_until?->isFuture(), 409);
        $binding = ['transport' => $j->transport, 'operator_id' => $j->operator_id, 'connection_id' => $j->network_connection_id, 'router_id' => $j->router_id, 'job_id' => $j->id, 'account_id' => $j->network_account_id, 'peer_id' => $entry['peer_id'], 'lease_id' => $a->lease_id, 'router_revision' => $j->snapshot['router_revision'], 'profile_revision' => $j->snapshot['profile_revision'], 'decision_revision' => $j->decision_revision];
        $target = array_diff_key($j->snapshot['target'], ['disabled' => true]);
        $target['phase'] = $a->phase;
        $out = $this->process($entry['command'], ['version' => 1, ...$binding, 'permit_until' => $a->permit_until->toIso8601String(), 'username' => $access->username, 'password' => $access->password, 'target' => $target]);
        foreach ($binding as $key => $expected) {
            abort_unless(($out[$key] ?? null) === $expected, 409);
        }
        abort_unless(($out['protocol'] ?? null) === 'network-job/1' && ($out['phase'] ?? null) === $a->phase && CarbonImmutable::parse($out['observed_at'] ?? '1970-01-01')->between(now()->subMinute(), now()->addSeconds(5)) && ($j->transport !== 'direct_api_ssl' || ($out['code'] ?? null) !== 'COMPLETED' || ($out['source_restricted'] ?? false) === true), 409);

        return $this->normalize($out);
    }

    public function normalize(array $out): array
    {
        abort_unless(in_array($out['code'] ?? null, ['UNREACHABLE', 'AUTH_FAILED', 'IDENTITY_UNAVAILABLE', 'PARSE_FAILED', 'SOURCE_RESTRICTION_FAILED', 'UNSUPPORTED_AUTH', 'PERMISSION_DENIED', 'RESULT_LIMIT', 'DECISION_CHANGED', 'COMPLETED', 'EXECUTION_UNKNOWN', 'CONNECTION_UNAVAILABLE', 'CONNECTION_FAILED', 'TLS_FAILED', 'TLS_VERIFICATION_FAILED', 'AUTHENTICATION_FAILED', 'INSUFFICIENT_PERMISSION', 'READ_ONLY_VIOLATION', 'IDENTITY_CONFLICT', 'TARGET_CONFLICT', 'SOURCE_RESTRICTED', 'SOURCE_NOT_RESTRICTED', 'INVALID_REQUEST', 'LOCAL_SECRET_UNAVAILABLE', 'UNSUPPORTED_VERSION', 'POLICY_UNAVAILABLE', 'TARGET_NOT_ALLOWED', 'TARGET_CHANGED', 'PERMIT_EXPIRED'], true) && is_bool($out['write_attempted'] ?? null), 422);
        $result = ['code' => $out['code'], 'write_attempted' => $out['write_attempted']];
        foreach (['before', 'after'] as $key) {
            $state = $out[$key] ?? null;
            if ($state !== null) {
                abort_unless(is_array($state) && array_diff(array_keys($state), ['disabled', 'sessions', 'version', 'model']) === [] && is_bool($state['disabled'] ?? null) && is_int($state['sessions'] ?? null) && $state['sessions'] >= 0 && $state['sessions'] <= 16 && is_string($state['version'] ?? null) && strlen($state['version']) <= 64 && is_string($state['model'] ?? null) && strlen($state['model']) <= 160 && ! preg_match('/[\x00-\x1f\x7f]/', $state['model'].$state['version']), 422);
            }
            $result[$key] = $state;
        }
        abort_unless($out['code'] !== 'COMPLETED' || $result['after'] !== null, 422);

        return $result;
    }
}
