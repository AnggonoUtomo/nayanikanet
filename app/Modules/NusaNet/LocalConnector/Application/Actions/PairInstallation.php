<?php

namespace App\Modules\NusaNet\LocalConnector\Application\Actions;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\LocalConnector\Application\Queries\ConnectorCondition;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\NetworkConnection\Application\Queries\PairingProfiles;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PairInstallation
{
    public const VERSION = '0.4.1';

    public const PROTOCOL = 1;

    public const FIELDS = ['operator_id', 'network_connection_id', 'installation_id', 'platform', 'version', 'protocol_version', 'request_id', 'timestamp'];

    public static function message(string $operation, array $d, string $secret): string
    {
        return implode("\n", [$operation, ...array_map(fn ($key) => (string) $d[$key], self::FIELDS), $operation === 'pair' ? $d['public_key'] : $d['connector_id'], hash('sha256', $secret)]);
    }

    private function validated(string $operation, array $input): array
    {
        $d = app(ManageInstallations::class)->validate($input, [...self::FIELDS, ...($operation === 'pair' ? ['token', 'public_key', 'signature'] : ['connector_id', 'signature'])], ['operator_id' => 'required|ulid', 'network_connection_id' => 'required|ulid', 'installation_id' => 'required|uuid', 'platform' => 'required|in:windows/amd64,linux/amd64', 'version' => 'required|string|max:30', 'protocol_version' => 'required|integer', 'request_id' => 'required|uuid', 'timestamp' => 'required|date_format:Y-m-d\TH:i:sP', 'signature' => 'required|string|size:88', ...($operation === 'pair' ? ['token' => 'required|string|size:68|regex:/^nnp_[a-f0-9]{64}$/D', 'public_key' => 'required|string|size:44'] : ['connector_id' => 'required|ulid'])]);
        abort_unless(app(ModuleAvailability::class)->active('nusanet.local-connector'), 403);
        abort_unless(($d['version'] === '0.1.0' || ConnectorCondition::compatible($d['version'], (int) $d['protocol_version'])) && (int) $d['protocol_version'] === self::PROTOCOL, 426);
        $time = CarbonImmutable::parse($d['timestamp']);
        abort_unless($time->gte(now()->subMinutes(5)) && $time->lte(now()->addSeconds(30)), 401);

        return $d;
    }

    private function signature(string $operation, array $d, string $key, string $secret): void
    {
        $public = base64_decode($key, true);
        $sig = base64_decode($d['signature'], true);
        abort_unless($public !== false && strlen($public) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES && $sig !== false && strlen($sig) === SODIUM_CRYPTO_SIGN_BYTES, 401);
        abort_unless(sodium_crypto_sign_verify_detached($sig, self::message($operation, $d, $secret), $public), 401);
    }

    public function pair(array $input): array
    {
        $d = $this->validated('pair', $input);
        $this->signature('pair', $d, $d['public_key'], $d['token']);
        $token = DB::table('connector_pairing_tokens')->where('token_hash', hash('sha256', $d['token']))->first();
        abort_unless($token && $token->operator_id === $d['operator_id'] && $token->network_connection_id === $d['network_connection_id'], 401);

        return DB::transaction(function () use ($d, $token) {
            app(PairingProfiles::class)->lock($d['operator_id'], $d['network_connection_id']);
            $t = DB::table('connector_pairing_tokens')->lockForUpdate()->find($token->id);
            abort_if($t->revoked_at !== null || CarbonImmutable::parse($t->expires_at)->lte(now()), 401);
            abort_if($t->used_at !== null, 409);
            $fingerprint = hash('sha256', base64_decode($d['public_key'], true));
            abort_if(Connector::where('installation_id', $d['installation_id'])->orWhere('public_key_fingerprint', $fingerprint)->orWhere(fn ($q) => $q->where('network_connection_id', $d['network_connection_id'])->whereNull('revoked_at'))->exists(), 409);
            $credential = 'nnc_'.bin2hex(random_bytes(32));
            $id = (string) Str::ulid();
            (new Connector)->forceFill(['id' => $id, 'operator_id' => $d['operator_id'], 'network_connection_id' => $d['network_connection_id'], 'name' => $t->name, 'installation_id' => $d['installation_id'], 'platform' => $d['platform'], 'version' => $d['version'], 'protocol_version' => self::PROTOCOL, 'public_key' => $d['public_key'], 'public_key_fingerprint' => $fingerprint, 'credential_hash' => hash('sha256', $credential), 'status' => 'OFFLINE', 'paired_at' => now()->toIso8601String()])->save();
            DB::table('connector_pairing_tokens')->where('id', $t->id)->update(['used_at' => now()->toIso8601String(), 'revision' => $t->revision + 1]);
            app(ManageInstallations::class)->event($d['operator_id'], $d['network_connection_id'], $id, null, 'paired', $id, $d['request_id'], hash('sha256', self::message('pair', $d, $d['token'])), null);

            return ['connector_id' => $id, 'operator_id' => $d['operator_id'], 'network_connection_id' => $d['network_connection_id'], 'installation_id' => $d['installation_id'], 'credential' => $credential, 'public_key_fingerprint' => $fingerprint, 'protocol_version' => self::PROTOCOL, 'version' => $d['version'], 'state' => 'PAIRED_NO_HEARTBEAT'];
        });
    }

    public function identity(array $input, string $credential): array
    {
        $d = $this->validated('identity', $input);
        abort_unless(preg_match('/^nnc_[a-f0-9]{64}$/D', $credential), 401);
        $candidate = Connector::where('credential_hash', hash('sha256', $credential))->find($d['connector_id']);
        abort_unless($candidate && $candidate->revoked_at === null && $candidate->operator_id === $d['operator_id'] && $candidate->network_connection_id === $d['network_connection_id'], 401);

        return DB::transaction(function () use ($d, $credential) {
            app(PairingProfiles::class)->lock($d['operator_id'], $d['network_connection_id']);
            $c = Connector::where('operator_id', $d['operator_id'])->where('network_connection_id', $d['network_connection_id'])->lockForUpdate()->find($d['connector_id']);
            abort_unless($c && $c->revoked_at === null && $c->status !== 'REVOKED' && hash_equals($c->credential_hash, hash('sha256', $credential)) && $c->installation_id === $d['installation_id'] && $c->platform === $d['platform'], 401);
            $this->signature('identity', $d, $c->getRawOriginal('public_key'), $credential);
            abort_if(DB::table('connector_requests')->where('connector_id', $c->id)->where('request_id', $d['request_id'])->exists(), 409);
            DB::table('connector_requests')->insert(['operator_id' => $c->operator_id, 'connector_id' => $c->id, 'request_id' => $d['request_id'], 'created_at' => now()->toIso8601String()]);

            return ['connector_id' => $c->id, 'operator_id' => $c->operator_id, 'network_connection_id' => $c->network_connection_id, 'installation_id' => $c->installation_id, 'public_key_fingerprint' => $c->public_key_fingerprint, 'version' => $d['version'], 'protocol_version' => self::PROTOCOL, 'state' => 'PAIRED_NO_HEARTBEAT'];
        });
    }
}
