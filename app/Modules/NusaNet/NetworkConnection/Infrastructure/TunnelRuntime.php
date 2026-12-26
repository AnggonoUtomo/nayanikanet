<?php

namespace App\Modules\NusaNet\NetworkConnection\Infrastructure;

use App\Modules\NusaNet\NetworkConnection\Domain\ReadOnlyRouterPolicy;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\TunnelProvision;
use App\Modules\NusaNet\RouterOperations\Application\Actions\RouterPayload;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class TunnelRuntime
{
    /** Jalur proses tetap berasal dari konfigurasi host; rahasia hanya melalui stdin. */
    protected function process(array $command, #[\SensitiveParameter] array $input): array
    {
        abort_unless(count($command) > 0 && count($command) <= 30 && is_string($command[0]) && is_file($command[0]), 409);
        foreach ($command as $argument) {
            abort_unless(is_string($argument) && ! preg_match('/[\x00-\x1f]/', $argument), 409);
        }
        $process = new Process($command, base_path(), null, json_encode($input, JSON_THROW_ON_ERROR), 40);
        $process->setOptions(['create_new_console' => false]);
        $bytes = 0;
        $process->run(function ($type, $buffer) use (&$bytes) {
            $bytes += strlen($buffer);
            if ($bytes > 1048576) {
                throw new \RuntimeException('Hasil pembacaan melebihi batas aman.');
            }
        });
        abort_unless(in_array($process->getExitCode(), [0, 1, 2], true) && $process->getErrorOutput() === '', 409);

        return json_decode($process->getOutput(), true, 20, JSON_THROW_ON_ERROR);
    }

    public function inspect(NetworkConnection $profile, TunnelProvision $provision, array $job = []): array
    {
        $unknown = ['code' => 'EXECUTION_UNKNOWN', 'observation' => null, 'gateway_verified' => false, 'observed_at' => now()->toIso8601String()];
        $stage = 'TARGET_BINDING';
        try {
            abort_unless($profile->operator_id === $provision->operator_id && $profile->id === $provision->network_connection_id
                && $profile->mode === 'secure_tunnel' && ($profile->requirements['peer_identity'] ?? null) === $provision->peer_id, 409);
            $registry = app(TunnelRegistry::class);
            $peer = $registry->peer($provision->gateway_key, $provision->peer_id, $profile->operator_id, $profile->id);
            abort_unless(hash_equals($provision->target_hash, TunnelRegistry::digest($peer)), 409);
            $gateway = $registry->gateway($provision->gateway_key);
            $context = ['operator_id' => $profile->operator_id, 'connection_id' => $profile->id, 'peer_id' => $provision->peer_id, 'profile_revision' => $profile->revision];
            $nonce = (string) Str::uuid();
            $stage = 'GATEWAY_PROOF';
            $proof = $this->process($gateway['probe_command'] ?? [], ['version' => 1, ...$context, 'nonce' => $nonce, 'target_hash' => $provision->target_hash]);
            abort_unless(($proof['protocol'] ?? null) === 'gateway-proof/1' && ($proof['nonce'] ?? null) === $nonce
                && ($proof['target_hash'] ?? null) === $provision->target_hash, 409);
            foreach ($context as $key => $value) {
                abort_unless(($proof[$key] ?? null) === $value, 409);
            }
            $at = CarbonImmutable::parse($proof['observed_at'] ?? '1970-01-01');
            abort_unless($at->between(now()->subSeconds(45), now()->addSeconds(15)), 409);
            foreach (['peer_authenticated', 'routes_restricted', 'source_restricted'] as $check) {
                abort_unless(($proof['checks'][$check] ?? null) === true, 409);
            }
            $request = ['version' => 1, ...$context, ...$job, 'operation' => $job['operation'] ?? 'ROUTER_INSPECT', 'username' => $provision->username, 'password' => $provision->password];
            $stage = 'READER_PROCESS';
            $result = $this->process($gateway['read_command'] ?? [], $request);
            if (in_array($result['code'] ?? null, ['INVALID_REQUEST', 'POLICY_UNAVAILABLE', 'TARGET_NOT_ALLOWED'], true)) {
                return [...$unknown, 'diagnostic' => 'READER_'.$result['code']];
            }
            $stage = 'READER_ENVELOPE';
            abort_unless(($result['protocol'] ?? null) === 'server-read/1', 409);
            $stage = 'READER_BINDING';
            foreach ([...$context, ...$job, 'operation' => $request['operation']] as $key => $value) {
                $stage = 'READER_BINDING_'.strtoupper($key);
                abort_unless(($result[$key] ?? null) === $value, 409);
            }
            $observed = CarbonImmutable::parse($result['observed_at'] ?? '1970-01-01');
            $stage = 'READER_CLOCK';
            abort_unless($observed->between(now()->subSeconds(60), now()->addSeconds(15)), 409);
            $code = $result['code'] ?? '';
            $stage = 'READER_PAYLOAD';
            if ($code === 'IDENTITY_CONFLICT') {
                return [...$unknown, 'code' => 'IDENTITY_CONFLICT', 'gateway_verified' => true];
            }
            $normalized = app(RouterPayload::class)->normalize('result', ['job_id' => $job['job_id'] ?? (string) Str::ulid(), 'lease_id' => (string) Str::uuid(), 'code' => $code, 'observation' => $result['observation'] ?? null]);
            $observation = $normalized['observation'];
            if ($observation) {
                abort_unless(hash_equals($peer['fingerprint'], $observation['fingerprint']), 409);
                if (! ReadOnlyRouterPolicy::allows($observation['permissions'])) {
                    return [...$unknown, 'code' => 'PERMISSION_DENIED', 'gateway_verified' => true];
                }
                if ($request['operation'] === 'ROUTER_INSPECT') {
                    abort_unless($observation['profiles'] === [] && $observation['secrets'] === [] && $observation['active'] === [], 409);
                }
            }

            return ['code' => $code, 'observation' => $observation, 'gateway_verified' => true, 'observed_at' => $observed->toIso8601String()];
        } catch (\Throwable) {
            // Tidak meneruskan stderr, JSON mentah atau exception proses yang mungkin berisi rahasia.
            return [...$unknown, 'diagnostic' => $stage];
        }
    }
}
