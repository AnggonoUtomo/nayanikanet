<?php

namespace App\Modules\NusaNet\LocalConnector\Application\Actions;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\LocalConnector\Application\Queries\ConnectorCondition;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\NetworkConnection\Application\Queries\PairingProfiles;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ReceiveHeartbeat
{
    public static function message(array $d, string $credential): string
    {
        return PairInstallation::message('heartbeat', $d, $credential)."\n".$d['health'];
    }

    public function execute(array $input, string $credential): array
    {
        abort_unless(app(ModuleAvailability::class)->active('nusanet.local-connector'), 403);
        $d = app(ManageInstallations::class)->validate($input, [...PairInstallation::FIELDS, 'connector_id', 'signature', 'health'], [
            'operator_id' => 'required|ulid', 'network_connection_id' => 'required|ulid', 'connector_id' => 'required|ulid', 'installation_id' => 'required|uuid',
            'platform' => 'required|in:windows/amd64,linux/amd64', 'version' => ['required', 'string', 'max:30', 'regex:/^(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$/D'],
            'protocol_version' => 'required|integer|min:1|max:65535', 'request_id' => 'required|uuid', 'timestamp' => 'required|date_format:Y-m-d\TH:i:sP',
            'signature' => 'required|string|size:88', 'health' => 'required|in:READY,DEGRADED',
        ]);
        $reported = CarbonImmutable::parse($d['timestamp']);
        abort_unless($reported->gte(now()->subMinutes(5)) && $reported->lte(now()->addSeconds(30)) && preg_match('/^nnc_[a-f0-9]{64}$/D', $credential), 401);
        $candidate = Connector::where('credential_hash', hash('sha256', $credential))->find($d['connector_id']);
        $this->authenticate($candidate, $d, $credential);

        return DB::transaction(function () use ($d, $credential, $reported) {
            app(PairingProfiles::class)->lock($d['operator_id'], $d['network_connection_id']);
            $c = Connector::lockForUpdate()->find($d['connector_id']);
            $this->authenticate($c, $d, $credential);
            abort_if(($c->last_reported_at && $reported->lte($c->last_reported_at)) || DB::table('connector_requests')->where('connector_id', $c->id)->where('request_id', $d['request_id'])->exists(), 409);
            $before = [ConnectorCondition::state($c), $c->version, $c->protocol_version, $c->health];
            $compatible = ConnectorCondition::compatible($d['version'], (int) $d['protocol_version']);
            $c->forceFill(['last_seen_at' => now()->toIso8601String(), 'last_reported_at' => $reported, 'version' => $d['version'], 'protocol_version' => (int) $d['protocol_version'], 'health' => $d['health'], 'status' => $compatible ? 'ONLINE' : 'INCOMPATIBLE_VERSION'])->save();
            DB::table('connector_requests')->insert(['operator_id' => $c->operator_id, 'connector_id' => $c->id, 'request_id' => $d['request_id'], 'created_at' => now()->toIso8601String()]);
            DB::table('connector_requests')->where('connector_id', $c->id)->where('created_at', '<', now()->subMinutes(10)->toIso8601String())->delete();
            if ($before !== [ConnectorCondition::state($c), $c->version, $c->protocol_version, $c->health]) {
                app(ManageInstallations::class)->event($c->operator_id, $c->network_connection_id, $c->id, null, 'condition', $c->id, $d['request_id'], hash('sha256', self::message($d, $credential)), null, ['state' => ConnectorCondition::state($c), 'version' => $c->version, 'protocol_version' => $c->protocol_version, 'health' => $c->health]);
            }

            return ['connector_id' => $c->id, 'operator_id' => $c->operator_id, 'network_connection_id' => $c->network_connection_id, 'installation_id' => $c->installation_id,
                'public_key_fingerprint' => $c->public_key_fingerprint, 'version' => $c->version, 'protocol_version' => (int) $d['protocol_version'],
                'state' => ConnectorCondition::state($c), 'compatible' => $compatible, 'minimum_version' => ConnectorCondition::MINIMUM_VERSION, 'supported_protocol' => ConnectorCondition::PROTOCOL,
                'observed_at' => now()->toIso8601String(), 'last_seen_at' => $c->last_seen_at->toIso8601String(), 'interval_seconds' => 30, 'stale_after_seconds' => 90, 'offline_after_seconds' => 300,
                'writes_available' => false, 'router_state' => 'UNKNOWN'];
        });
    }

    private function authenticate(?Connector $c, array $d, string $credential): void
    {
        abort_unless($c && $c->revoked_at === null && $c->status !== 'REVOKED' && hash_equals($c->credential_hash, hash('sha256', $credential)) && $c->operator_id === $d['operator_id'] && $c->network_connection_id === $d['network_connection_id'] && $c->installation_id === $d['installation_id'] && $c->platform === $d['platform'], 401);
        $public = base64_decode($c->getRawOriginal('public_key'), true);
        $sig = base64_decode($d['signature'], true);
        abort_unless($sig !== false && strlen($sig) === SODIUM_CRYPTO_SIGN_BYTES && $public !== false && strlen($public) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES && sodium_crypto_sign_verify_detached($sig, self::message($d, $credential), $public), 401);
    }
}
