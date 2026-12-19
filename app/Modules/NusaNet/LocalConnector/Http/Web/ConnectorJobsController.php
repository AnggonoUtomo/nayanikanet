<?php

namespace App\Modules\NusaNet\LocalConnector\Http\Web;

use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageConnectorJobs;
use App\Modules\NusaNet\LocalConnector\Application\Queries\ConnectorJobsTable;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\ConnectorJob;
use App\Modules\NusaNet\NetworkConnection\Application\Queries\PairingProfiles;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ConnectorJobsController
{
    private function context(Request $r)
    {
        return $r->routeIs('platform.*') ? null : app(RequestOperatorContext::class)->current;
    }

    public function index(Request $r, ConnectorJobsTable $table)
    {
        $ctx = $this->context($r);
        app(ManageConnectorJobs::class)->authorize($r->user(), $ctx, 'viewAny');
        $canCreate = Gate::forUser($r->user())->allows('create', [ConnectorJob::class, $ctx]);
        $profiles = $canCreate ? app(PairingProfiles::class)->options($ctx?->operatorId) : [];
        $options = $canCreate ? Connector::join('operators', 'operators.id', '=', 'connectors.operator_id')->whereNull('connectors.revoked_at')->whereIn('connectors.network_connection_id', array_column($profiles, 'id'))->orderBy('connectors.name')->limit(200)->get(['connectors.id', 'connectors.name', 'connectors.revision', 'operators.name as operator_name']) : [];

        return Inertia::render('NusaNet/ConnectorJobs/Index', ['platform' => $ctx === null, 'table' => $table->for($r, $ctx === null), 'options' => $options, 'requestKey' => (string) Str::uuid(), 'observedAt' => now()->toIso8601String(), 'canCreate' => $canCreate]);
    }

    public function store(Request $r, ManageConnectorJobs $action)
    {
        $action->create($r->user(), $this->context($r), $r->except('_token'));

        return to_route($this->context($r) ? 'tenant.connector-jobs.index' : 'platform.connector-jobs.index', status: 303);
    }

    public function cancel(Request $r, string $id, ManageConnectorJobs $action)
    {
        $action->cancel($r->user(), $this->context($r), $id, $r->except('_token'));

        return to_route($this->context($r) ? 'tenant.connector-jobs.index' : 'platform.connector-jobs.index', status: 303);
    }

    public function diagnostics(Request $r, string $id, ManageConnectorJobs $action)
    {
        $ctx = $this->context($r);
        $action->authorize($r->user(), $ctx, 'export');
        $candidate = ConnectorJob::when($ctx, fn ($q) => $q->where('operator_id', $ctx->operatorId))->findOrFail($id);
        $out = DB::transaction(function () use ($r, $ctx, $candidate, $action) {
            Operator::whereKey($candidate->operator_id)->lockForUpdate()->firstOrFail();
            $j = ConnectorJob::lockForUpdate()->findOrFail($candidate->id);
            $action->authorize($r->user(), $ctx, 'export');
            abort_unless(in_array($j->code, ['COMPLETED', 'LOCAL_STORAGE_UNAVAILABLE', 'EXECUTION_UNKNOWN'], true), 409);
            $observation = $j->observation ? array_intersect_key($j->observation, array_flip(['version', 'platform', 'protocol_version', 'private_store'])) : null;
            $data = ['job_id' => $j->id, 'operator_id' => $j->operator_id, 'connector_id' => $j->connector_id, 'type' => $j->type, 'status' => $j->status, 'code' => $j->code, 'observed_at' => now()->toIso8601String(), 'router_state' => 'UNKNOWN', 'observation' => $observation];
            $action->event($j, 'diagnostics_exported', $r->user());

            return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
        });

        return response($out, 200, ['Content-Type' => 'application/json', 'Content-Disposition' => 'attachment; filename="diagnostik-'.$candidate->id.'.json"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
