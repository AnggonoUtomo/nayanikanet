<?php

namespace App\Modules\NusaNet\LocalConnector\Application\Actions;

use App\Core\Features\ModuleAvailability;
use App\Core\Support\ApplicationDataLock;
use App\Core\Support\RecoveryState;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\NetworkConnection\Application\Queries\PairingProfiles;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ConnectorRequests
{
    public const MINIMUM_VERSION = '0.3.0';

    public static function json(array $data): string
    {
        return json_encode($data ?: new \stdClass, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public static function message(string $op, array $d, string $credential): string
    {
        if (str_starts_with($op, 'network-')) {
            $d['payload'] = self::sorted($d['payload']);
        }
        $json = self::json($d['payload']);
        if (str_starts_with($op, 'router-') || str_starts_with($op, 'network-')) {
            $json = str_replace(['<', '>', '&'], ['\\u003c', '\\u003e', '\\u0026'], $json);
        }

        return PairInstallation::message('jobs/'.$op, $d, $credential)."\n".hash('sha256', $json);
    }

    private static function sorted(array $d): array
    {
        if (! array_is_list($d)) {
            ksort($d);
        }foreach ($d as &$v) {
            if (is_array($v)) {
                $v = self::sorted($v);
            }
        }

        return $d;
    }

    private function payload(string $op, array $raw): array
    {
        $v = app(ManageInstallations::class);
        if ($op === 'lease') {
            return $v->validate($raw, [], []);
        }
        $rules = ['job_id' => 'required|ulid', 'lease_id' => 'required|uuid'];
        if ($op === 'result') {
            $rules += ['code' => 'required|in:COMPLETED,LOCAL_STORAGE_UNAVAILABLE,EXECUTION_UNKNOWN', 'observation' => 'present|nullable|array'];
        }
        $d = $v->validate($raw, array_keys($rules), $rules);
        $out = ['job_id' => $d['job_id'], 'lease_id' => $d['lease_id']];
        if ($op === 'result') {
            $obs = $d['observation'];
            if ($d['code'] === 'EXECUTION_UNKNOWN') {
                abort_unless($obs === null, 422);
            } else {
                abort_unless(is_array($obs), 422);
                $r = $v->validate($obs, ['version', 'platform', 'protocol_version', 'private_store'], ['version' => 'required|string|max:30', 'platform' => 'required|in:windows/amd64,linux/amd64', 'protocol_version' => 'required|integer|in:1', 'private_store' => 'required|in:READY,UNAVAILABLE']);
                abort_unless(($d['code'] === 'COMPLETED') === ($r['private_store'] === 'READY'), 422);
                $obs = ['version' => $r['version'], 'platform' => $r['platform'], 'protocol_version' => (int) $r['protocol_version'], 'private_store' => $r['private_store']];
            }
            $out += ['code' => $d['code'], 'observation' => $obs];
        }

        return $out;
    }

    private function authenticate(?Connector $c, array $d, string $credential, string $op): void
    {
        abort_unless($c && ! $c->revoked_at && $c->status !== 'REVOKED' && hash_equals($c->credential_hash, hash('sha256', $credential)) && $c->operator_id === $d['operator_id'] && $c->network_connection_id === $d['network_connection_id'] && $c->installation_id === $d['installation_id'] && $c->platform === $d['platform'] && $c->version === $d['version'] && $c->protocol_version === (int) $d['protocol_version'], 401);
        $sig = base64_decode($d['signature'], true);
        $key = base64_decode($c->getRawOriginal('public_key'), true);
        abort_unless($sig !== false && strlen($sig) === 64 && $key !== false && strlen($key) === 32 && sodium_crypto_sign_verify_detached($sig, self::message($op, $d, $credential), $key), 401);
    }

    public function execute(string $op, array $input, string $credential, \Closure $handle, ?\Closure $normalize = null): array
    {
        $lock = app(ApplicationDataLock::class);
        $dataLock = $lock->acquire();
        try {
            return $this->executeLocked($op, $input, $credential, $handle, $normalize);
        } finally {
            $lock->release($dataLock);
        }
    }

    private function executeLocked(string $op, array $input, string $credential, \Closure $handle, ?\Closure $normalize): array
    {
        app(RecoveryState::class)->generation();
        abort_unless(in_array($op, ['lease', 'ack', 'result', 'router-lease', 'router-ack', 'router-result', 'network-lease', 'network-ack', 'network-result'], true) && app(ModuleAvailability::class)->active('nusanet.local-connector'), 403);
        $d = app(ManageInstallations::class)->validate($input, [...PairInstallation::FIELDS, 'connector_id', 'signature', 'payload'], ['operator_id' => 'required|ulid', 'network_connection_id' => 'required|ulid', 'connector_id' => 'required|ulid', 'installation_id' => 'required|uuid', 'platform' => 'required|in:windows/amd64,linux/amd64', 'version' => 'required|string|max:30', 'protocol_version' => 'required|integer|in:1', 'request_id' => 'required|uuid', 'timestamp' => 'required|date_format:Y-m-d\TH:i:sP', 'signature' => 'required|string|size:88', 'payload' => 'present|array']);
        abort_unless(preg_match(str_starts_with($op, 'network-') ? '/^0[.]5[.](0|[1-9][0-9]*)$/D' : (str_starts_with($op, 'router-') ? '/^0[.][45][.](0|[1-9][0-9]*)$/D' : '/^0[.][345][.](0|[1-9][0-9]*)$/D'), $d['version']), 426);
        $time = CarbonImmutable::parse($d['timestamp']);
        abort_unless($time->gte(now()->subMinutes(5)) && $time->lte(now()->addSeconds(30)) && preg_match('/^nnc_[a-f0-9]{64}$/D', $credential), 401);
        $d['payload'] = $normalize ? $normalize($d['payload']) : $this->payload($op, $d['payload']);
        if (! $normalize && isset($d['payload']['observation'])) {
            $obs = $d['payload']['observation'];
            abort_unless($obs['version'] === $d['version'] && $obs['platform'] === $d['platform'], 422);
        }
        $candidate = Connector::where('credential_hash', hash('sha256', $credential))->find($d['connector_id']);
        $this->authenticate($candidate, $d, $credential, $op);

        return DB::transaction(function () use ($op, $d, $credential, $handle) {
            $profile = app(PairingProfiles::class)->lock($d['operator_id'], $d['network_connection_id']);
            $c = Connector::lockForUpdate()->find($d['connector_id']);
            $this->authenticate($c, $d, $credential, $op);
            abort_unless(app(ModuleAvailability::class)->active('nusanet.local-connector'), 403);
            $hash = hash('sha256', self::message($op, $d, $credential));
            $old = DB::table('connector_requests')->where('connector_id', $c->id)->where('request_id', $d['request_id'])->first();
            abort_if($old && ($old->operation !== $op || ! hash_equals($old->request_hash ?? '', $hash)), 409);
            $cached = $old ? json_decode($old->response, true, flags: JSON_THROW_ON_ERROR) : null;
            $result = $handle($c, $profile, $d['payload'], $cached);
            if ($cached) {
                return $result;
            }
            $out = ['connector_id' => $c->id, 'operator_id' => $c->operator_id, 'network_connection_id' => $c->network_connection_id, 'installation_id' => $c->installation_id, 'request_id' => $d['request_id'], 'minimum_job_version' => self::MINIMUM_VERSION, 'protocol_version' => 1, 'server_time' => now()->toIso8601String(), ...$result];
            DB::table('connector_requests')->insert(['operator_id' => $c->operator_id, 'connector_id' => $c->id, 'request_id' => $d['request_id'], 'operation' => $op, 'request_hash' => $hash, 'response' => json_encode($out), 'created_at' => now()->toIso8601String()]);

            return $out;
        });
    }
}
