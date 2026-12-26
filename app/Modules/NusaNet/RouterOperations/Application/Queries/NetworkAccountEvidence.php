<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Queries;

use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\DirectProvision;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\TunnelProvision;
use App\Modules\NusaNet\RouterOperations\Domain\RouterAccessGateway;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkAccount;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkDecision;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJob;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class NetworkAccountEvidence
{
    /** disabled boleh berubah oleh tugas sah; persetujuan profil/identitas tetap utuh. */
    public function matchesManaged(NetworkAccount $m, array $e, array $target): bool
    {
        if (! $target['ready']) {
            return false;
        }
        if (hash_equals($m->evidence_hash, $target['hash'])) {
            return true;
        }
        if ($m->status !== 'MANAGED') {
            return false;
        }
        $d = NetworkDecision::where('operator_id', $m->operator_id)->where('network_account_id', $m->id)->first();
        $j = $d?->last_job_id ? NetworkJob::where('operator_id', $m->operator_id)->find($d->last_job_id) : null;

        return $j && $j->status === 'SUCCEEDED' && $j->decision_revision === $d->revision && ($j->snapshot['mapping_revision'] ?? null) === $m->revision
            && ($j->snapshot['target']['fingerprint'] ?? null) === $e['fingerprint'] && ($j->snapshot['target']['ppp_profile'] ?? null) === $target['profile']
            && ($j->after['disabled'] ?? null) === ($target['disabled'] === 'true');
    }

    public function read(Router $router): array
    {
        return $this->forRouters(collect([$router]))[$router->id];
    }

    public function forRouters($routers): array
    {
        $observations = DB::table('router_observations as o')->join('router_read_jobs as j', fn ($q) => $q->on('j.id', '=', 'o.job_id')->on('j.operator_id', '=', 'o.operator_id')->on('j.router_id', '=', 'o.router_id'))
            ->leftJoin('connectors as c', fn ($q) => $q->on('c.id', '=', 'j.connector_id')->on('c.operator_id', '=', 'o.operator_id')->on('c.network_connection_id', '=', 'j.network_connection_id'))
            ->join('network_connections as p', fn ($q) => $q->on('p.id', '=', 'j.network_connection_id')->on('p.operator_id', '=', 'o.operator_id'))
            ->whereIn('o.operator_id', $routers->pluck('operator_id')->unique())->whereIn('o.id', $routers->pluck('observation_id')->filter())
            ->select('o.*', 'j.transport', 'j.direct_provision_id', 'j.direct_revision', 'j.tunnel_provision_id', 'j.tunnel_revision', 'j.type', 'j.status as job_status', 'j.router_revision', 'j.profile_revision', 'j.connector_revision', 'j.connector_id', 'j.network_connection_id', 'p.mode', 'p.status as profile_status', 'p.revision as current_profile_revision', 'c.revision as current_connector_revision', 'c.version as connector_version', 'c.revoked_at', 'c.last_seen_at')->get()->keyBy('id');

        $profiles = NetworkConnection::whereIn('id', $routers->pluck('network_connection_id'))->get()->keyBy('id');
        $provisions = TunnelProvision::whereIn('id', $routers->pluck('tunnel_provision_id')->filter())->get()->keyBy('id');
        $directProvisions = DirectProvision::whereIn('id', $routers->pluck('direct_provision_id')->filter())->get()->keyBy('id');

        return $routers->mapWithKeys(function ($r) use ($observations, $profiles, $provisions, $directProvisions) {
            $p = $profiles[$r->network_connection_id] ?? null;
            $t = $provisions[$r->tunnel_provision_id] ?? null;
            $tunnelReady = $p && $t && app(RouterAccessGateway::class)->tunnelReady($p, $t);

            $d = $directProvisions[$r->direct_provision_id] ?? null;
            $directReady = $p && $d && app(RouterAccessGateway::class)->directReady($p, $d);

            return [$r->id => $this->evaluate($r, $observations[$r->observation_id] ?? null, $tunnelReady, $t?->binding_revision, $directReady, $d?->binding_revision)];
        })->all();
    }

    private function evaluate(Router $router, ?object $o, bool $tunnelReady, ?int $tunnelRevision, bool $directReady, ?int $directRevision): array
    {
        $data = $o?->data ? json_decode($o->data, true) : [];
        $ready = $o && $o->router_id === $router->id && $o->operator_id === $router->operator_id
            && $o->profile_status === 'ACTIVE'
            && (($o->mode === 'local_connector' && $o->transport === 'local_connector' && ! $o->revoked_at && preg_match('/^0[.][45][.](0|[1-9][0-9]*)$/D', $o->connector_version)
                && (int) $o->connector_revision === (int) $o->current_connector_revision && $o->last_seen_at && CarbonImmutable::parse($o->last_seen_at)->gte(now()->subMinutes(5)))
                || ($o->mode === 'secure_tunnel' && $o->transport === 'secure_tunnel' && $tunnelReady && $o->tunnel_provision_id === $router->tunnel_provision_id && (int) $o->tunnel_revision === $tunnelRevision)
                || ($o->mode === 'direct_api_ssl' && $o->transport === 'direct_api_ssl' && $directReady && $o->direct_provision_id === $router->direct_provision_id && (int) $o->direct_revision === $directRevision))
            && $o->code === 'COMPLETED' && $o->type === 'PPP_DISCOVER' && $o->job_status === 'SUCCEEDED'
            && $o->job_id === $router->latest_job_id && in_array($router->status, ['LIMITED', 'SUPPORTED'], true)
            && $router->fingerprint && ($data['fingerprint'] ?? null) === $router->fingerprint
            && $o->connector_id === $router->connector_id && $o->network_connection_id === $router->network_connection_id
            && (int) $o->router_revision === $router->revision && (int) $o->profile_revision === (int) $o->current_profile_revision
            && CarbonImmutable::parse($o->observed_at)->between(now()->subMinutes(5), now()->addSeconds(30))
            && ($data['capabilities']['secret'] ?? false);
        $rows = [];
        foreach ($data['secrets'] ?? [] as $secret) {
            if (! is_array($secret) || ! is_string($secret['name'] ?? null)) {
                continue;
            }
            // Daftar izin kolom: data asing dan kata sandi tidak pernah dikirim ke UI.
            $rows[] = array_intersect_key($secret, array_flip(['name', 'profile', 'service', 'disabled']));
        }

        return ['ready' => (bool) $ready, 'observation_id' => $o?->id, 'observed_at' => $o ? CarbonImmutable::parse($o->observed_at)->toIso8601String() : null, 'rows' => $rows, 'fingerprint' => $router->fingerprint];
    }

    public function target(array $evidence, string $username): array
    {
        $rows = array_values(array_filter($evidence['rows'], fn ($r) => $r['name'] === $username));
        $row = count($rows) === 1 ? $rows[0] : null;
        $reason = mb_strlen($username) > 160 || trim($username) === '' ? 'Nama akun di luar batas pemetaan yang didukung.' : (! $evidence['ready'] ? 'Pengamatan atau koneksi perlu diperbarui melalui halaman Router.'
            : (count($rows) > 1 ? 'Nama pengguna ganda pada router ini.'
                : (! $row ? 'Target tidak ditemukan pada pengamatan terbaru. Jangan memilih akun pengganti.'
                    : (($row['service'] ?? '') !== 'pppoe' || ! in_array($row['disabled'] ?? null, ['true', 'false'], true) ? 'Target bukan akun PPPoE dengan kondisi yang dikenal.' : null))));

        return ['ready' => $reason === null, 'reason' => $reason, 'status' => count($rows) === 0 && $evidence['ready'] ? 'UNMATCHED' : 'CONFLICT',
            'profile' => $row['profile'] ?? null, 'disabled' => $row['disabled'] ?? null,
            'hash' => $row ? hash('sha256', json_encode([$evidence['fingerprint'], $username, $row['profile'] ?? '', $row['service'] ?? '', $row['disabled'] ?? ''], JSON_THROW_ON_ERROR)) : null];
    }
}
