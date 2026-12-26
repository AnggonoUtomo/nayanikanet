<?php

namespace App\Modules\NusaNet\NetworkConnection\Http\Web;

use App\Modules\NusaNet\NetworkConnection\Application\Actions\DirectProvisioning;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\TunnelProvisioning;
use App\Modules\NusaNet\NetworkConnection\Application\Queries\ConnectionData;
use App\Modules\NusaNet\NetworkConnection\Application\Queries\ConnectionsTable;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ConnectionController
{
    private function context(Request $request)
    {
        return $request->routeIs('platform.network-connections.*') ? null : app(RequestOperatorContext::class)->current;
    }

    private function routePrefix(Request $request): string
    {
        return $request->routeIs('platform.network-connections.*') ? 'platform.network-connections.' : 'tenant.network-connections.';
    }

    public function index(Request $request, ConnectionsTable $table)
    {
        $platform = $this->context($request) === null;

        return Inertia::render($platform ? 'NusaNet/NetworkConnections/PlatformIndex' : 'NusaNet/NetworkConnections/Index', ['table' => $table->for($request, $platform), 'requestKey' => (string) Str::uuid()]);
    }

    public function show(Request $request, string $connection, ConnectionData $data)
    {
        $ctx = $this->context($request);
        Gate::authorize($ctx ? 'tenantView' : 'platformView', $ctx ? [NetworkConnection::class, $ctx] : NetworkConnection::class);
        $p = NetworkConnection::query()->with('verification')->join('operators', 'operators.id', '=', 'network_connections.operator_id')->select('network_connections.*', 'operators.name AS operator_name', 'operators.code AS operator_code')->when($ctx, fn ($q) => $q->where('network_connections.operator_id', $ctx->operatorId))->findOrFail($connection);

        return Inertia::render('NusaNet/NetworkConnections/Show', ['profile' => $data->present($request->user(), $ctx, $p, true), 'platform' => $ctx === null]);
    }

    public function store(Request $request, ManageConnections $action)
    {
        try {
            $p = $action->create($request->user(), $this->context($request), $request->except('_token'));
        } catch (ValidationException $e) {
            $request->replace([]);
            throw $e;
        }

        return to_route('tenant.network-connections.show', $p->id, 303);
    }

    public function transition(Request $request, string $connection, ManageConnections $action)
    {
        try {
            $p = $action->transition($request->user(), $this->context($request), $connection, $request->except('_token'));
        } catch (ValidationException $e) {
            $request->replace([]);
            throw $e;
        }

        return to_route($this->routePrefix($request).'show', $p->id, 303);
    }

    public function provisionDirect(Request $request, string $connection, DirectProvisioning $action)
    {
        return $this->saveProvision($request, $connection, $action);
    }

    public function provision(Request $request, string $connection, TunnelProvisioning $action)
    {
        return $this->saveProvision($request, $connection, $action);
    }

    private function saveProvision(Request $request, string $connection, TunnelProvisioning|DirectProvisioning $action)
    {
        try {
            $action->save($request->user(), $connection, $request->except('_token'));
        } catch (ValidationException|AuthorizationException|HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Penyiapan akses jaringan gagal.', ['exception_type' => get_class($e)]);
            throw ValidationException::withMessages(['form' => 'Penyiapan belum dapat disimpan. Periksa konfigurasi server dan coba kembali.']);
        } finally {
            // Semua jalur, termasuk kegagalan tak terduga, membersihkan old input.
            $request->replace([]);
        }

        return to_route('platform.network-connections.show', $connection, 303)->withHeaders(['Cache-Control' => 'private, no-store']);
    }
}
