<?php

namespace App\Modules\NusaNet\NetworkConnection\Infrastructure;

use App\Modules\NusaNet\NetworkConnection\Domain\ReadOnlyRouterPolicy;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\DirectProvision;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\RouterOperations\Application\Actions\RouterPayload;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

class DirectRuntime
{
    use RunsRouterProcess;

    public function inspect(NetworkConnection $profile, DirectProvision $provision, array $job = []): array
    {
        $unknown = ['code' => 'EXECUTION_UNKNOWN', 'observation' => null, 'direct_verified' => false, 'observed_at' => now()->toIso8601String()];
        try {
            abort_unless($profile->operator_id === $provision->operator_id && $profile->id === $provision->network_connection_id && $profile->mode === 'direct_api_ssl', 409);
            $registry = app(DirectRegistry::class);
            $target = $registry->target($provision->reader_key, $provision->target_key, $profile->operator_id, $profile->id);
            $reader = $registry->reader($provision->reader_key);
            abort_unless(hash_equals($provision->target_hash, DirectRegistry::digest($target, $reader)), 409);
            $context = ['transport' => 'direct_api_ssl', 'operator_id' => $profile->operator_id, 'connection_id' => $profile->id, 'peer_id' => $provision->target_key, 'profile_revision' => $profile->revision];
            $request = ['version' => 1, ...$context, ...$job, 'operation' => $job['operation'] ?? 'ROUTER_INSPECT', 'username' => $provision->username, 'password' => $provision->password];
            $result = $this->process($reader['read_command'] ?? [], $request);
            abort_unless(($result['protocol'] ?? null) === 'server-read/1', 409);
            foreach ([...$context, ...$job, 'operation' => $request['operation']] as $key => $value) {
                abort_unless(($result[$key] ?? null) === $value, 409);
            }
            $observed = CarbonImmutable::parse($result['observed_at'] ?? '1970-01-01');
            abort_unless($observed->between(now()->subSeconds(60), now()->addSeconds(15)), 409);
            if (($result['code'] ?? null) === 'IDENTITY_CONFLICT') {
                return [...$unknown, 'code' => 'IDENTITY_CONFLICT', 'direct_verified' => true];
            }
            // DNS/ACL yang tidak terbukti bukan hasil pembacaan yang boleh diterima.
            if (($result['source_restricted'] ?? null) !== true) {
                return $unknown;
            }
            $normalized = app(RouterPayload::class)->normalize('result', ['job_id' => $job['job_id'] ?? (string) Str::ulid(), 'lease_id' => (string) Str::uuid(), 'code' => $result['code'] ?? '', 'observation' => $result['observation'] ?? null]);
            $o = $normalized['observation'];
            if ($o) {
                abort_unless(hash_equals($target['fingerprint'], $o['fingerprint']) && ReadOnlyRouterPolicy::allows($o['permissions']), 409);
                if ($request['operation'] === 'ROUTER_INSPECT') {
                    abort_unless($o['profiles'] === [] && $o['secrets'] === [] && $o['active'] === [], 409);
                }
            }

            return ['code' => $normalized['code'], 'observation' => $o, 'direct_verified' => true, 'observed_at' => $observed->toIso8601String()];
        } catch (\Throwable) {
            // Jangan meneruskan stderr, payload atau pesan exception yang mengandung kredensial.
            return $unknown;
        }
    }
}
