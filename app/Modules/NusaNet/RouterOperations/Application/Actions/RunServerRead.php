<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Actions;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\ConnectionSwitches;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\DirectRuntime;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\TunnelRuntime;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\RouterOperations\Domain\RouterAccessGateway;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\RouterReadJob;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

abstract class RunServerRead
{
    abstract protected function transport(): string;

    private function allowed(RouterReadJob $j): bool
    {
        try {
            $u = User::findOrFail($j->requested_by);
            $ctx = app(ResolveOperatorContext::class)->resolve($u, $j->operator_id);

            return app(ModuleAvailability::class)->active('nusanet.router-operations')
                && ($j->connection_switch_id ? Gate::forUser($u)->allows('tenantCreate', [NetworkConnection::class, $ctx]) : Gate::forUser($u)->allows($j->type === 'PPP_DISCOVER' ? 'discover' : 'inspect', [Router::class, $ctx]));
        } catch (\Throwable) {
            return false;
        }
    }

    private function current(RouterReadJob $j, Router $r, $p, $t): bool
    {
        if ($j->connection_switch_id) {
            return ! $j->expires_at->isPast() && $this->allowed($j) && app(ConnectionSwitches::class)->current($j, $r, $p, null, $t);
        }
        $prefix = $this->transport() === 'direct_api_ssl' ? 'direct' : 'tunnel';

        return $t && $j->transport === $this->transport() && $r->transport === $this->transport()
            && $r->{$prefix.'_provision_id'} === $t->id && $j->{$prefix.'_provision_id'} === $t->id
            && (int) $j->{$prefix.'_revision'} === $t->binding_revision
            && $j->network_connection_id === $r->network_connection_id
            && $j->profile_revision === $p->revision && $j->router_revision === $r->revision && $r->latest_job_id === $j->id
            && ! $j->expires_at->isPast() && $this->allowed($j);
    }

    public function execute(string $id): void
    {
        $seed = RouterReadJob::findOrFail($id);
        if ($seed->transport !== $this->transport() || $seed->status !== 'PENDING') {
            return;
        }
        try {
            $start = DB::transaction(function () use ($seed) {
                [$p, , $t] = app(RouterAccessGateway::class)->lock($seed->operator_id, $seed->network_connection_id, null);
                $r = Router::where('operator_id', $seed->operator_id)->lockForUpdate()->findOrFail($seed->router_id);
                $j = RouterReadJob::lockForUpdate()->findOrFail($seed->id);
                if ($j->status !== 'PENDING') {
                    return null;
                }
                abort_unless($this->current($j, $r, $p, $t), 409);
                $j->forceFill(['status' => 'RUNNING', 'attempts' => 1, 'acknowledged_at' => now()])->save();

                return [$p, $t, $j];
            });
            if (! $start) {
                return;
            }
            [$p, $t, $j] = $start;
            // Jaringan dijalankan di luar transaksi; worker memeriksa ulang sesudahnya.
            $runtime = $this->transport() === 'direct_api_ssl' ? DirectRuntime::class : TunnelRuntime::class;
            $result = app($runtime)->inspect($p, $t, ['router_id' => $j->router_id, 'job_id' => $j->id, 'router_revision' => $j->router_revision, 'operation' => $j->type]);
            DB::transaction(function () use ($seed, $result) {
                [$p, , $t] = app(RouterAccessGateway::class)->lock($seed->operator_id, $seed->network_connection_id, null);
                $r = Router::where('operator_id', $seed->operator_id)->lockForUpdate()->findOrFail($seed->router_id);
                $j = RouterReadJob::lockForUpdate()->findOrFail($seed->id);
                if ($j->status !== 'RUNNING') {
                    return;
                }
                abort_unless($this->current($j, $r, $p, $t), 409);
                $code = ($result[$this->transport() === 'direct_api_ssl' ? 'direct_verified' : 'gateway_verified'] ?? false) === true ? $result['code'] : 'EXECUTION_UNKNOWN';
                $obs = $code === 'EXECUTION_UNKNOWN' ? null : ($result['observation'] ?? null);
                if ($code !== 'IDENTITY_CONFLICT') {
                    $d = app(RouterPayload::class)->normalize('result', ['job_id' => $j->id, 'lease_id' => (string) Str::uuid(), 'code' => $code, 'observation' => $obs]);
                    $obs = $d['observation'];
                }
                app(RouterReadResults::class)->accept($r, $j, $code, $obs, hash('sha256', json_encode([$code, $obs], JSON_THROW_ON_ERROR)));
            });
        } catch (\Throwable) {
            $this->supersede($seed);
        }
    }

    private function supersede(RouterReadJob $seed): void
    {
        DB::transaction(function () use ($seed) {
            Operator::whereKey($seed->operator_id)->lockForUpdate()->firstOrFail();
            $r = Router::where('operator_id', $seed->operator_id)->lockForUpdate()->findOrFail($seed->router_id);
            $j = RouterReadJob::lockForUpdate()->findOrFail($seed->id);
            if (in_array($j->status, ['PENDING', 'RUNNING'], true)) {
                $j->forceFill(['status' => 'SUPERSEDED', 'code' => 'DECISION_CHANGED', 'finished_at' => now()])->save();
                if ($j->connection_switch_id) {
                    app(ConnectionSwitches::class)->cancelPending($r);
                }
                app(ManageRouters::class)->event($r, 'superseded', null, $j->id);
            }
        });
    }
}
