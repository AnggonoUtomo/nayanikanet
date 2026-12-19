<?php

namespace App\Modules\NusaNet\LocalConnector\Http\Web;

use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageInstallations;
use App\Modules\NusaNet\LocalConnector\Application\Queries\ConnectorDownloads;
use App\Modules\NusaNet\LocalConnector\Application\Queries\InstallationData;
use App\Modules\NusaNet\LocalConnector\Application\Queries\InstallationsTable;
use App\Modules\NusaNet\NetworkConnection\Application\Queries\PairingProfiles;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class InstallationsController
{
    private function context(Request $r)
    {
        return $r->routeIs('platform.connectors.*') ? null : app(RequestOperatorContext::class)->current;
    }

    public function index(Request $r, InstallationsTable $table, InstallationData $data, ConnectorDownloads $downloads)
    {
        $ctx = $this->context($r);
        app(ManageInstallations::class)->authorize($r->user(), $ctx, 'view');

        return Inertia::render($ctx ? 'NusaNet/Connectors/Index' : 'NusaNet/Connectors/PlatformIndex', ['table' => $table->for($r, $ctx === null), 'profiles' => app(PairingProfiles::class)->options($ctx?->operatorId), 'tokens' => $data->tokens($ctx), 'requestKey' => (string) Str::uuid(), 'observedAt' => now()->toIso8601String(), 'events' => DB::table('connector_events')->when($ctx, fn ($q) => $q->where('operator_id', $ctx->operatorId))->orderByDesc('created_at')->orderByDesc('id')->limit(30)->get(['id', 'operator_id', 'action', 'subject_id', 'reason', 'created_at']), 'downloads' => collect(['windows-amd64', 'linux-amd64'])->mapWithKeys(fn ($p) => [$p => ($a = $downloads->artifact($p)) ? collect($a)->except('path')->all() : null])->all()]);
    }

    public function issue(Request $r, ManageInstallations $action)
    {
        $result = $action->issue($r->user(), $this->context($r), $r->except('_token'));

        return response()->json($result, 201, ['Cache-Control' => 'private, no-store', 'Pragma' => 'no-cache']);
    }

    public function revoke(Request $r, string $type, string $id, ManageInstallations $action)
    {
        $action->revoke($r->user(), $this->context($r), $type, $id, $r->except('_token'));

        return to_route($this->context($r) ? 'tenant.connectors.index' : 'platform.connectors.index', status: 303);
    }

    public function download(Request $r, string $platform, ConnectorDownloads $downloads, ManageInstallations $action)
    {
        $action->authorize($r->user(), $this->context($r), 'download');
        $a = $downloads->artifact($platform);
        abort_unless($a, 404);

        return response()->download($a['path'],$a['name'],['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
