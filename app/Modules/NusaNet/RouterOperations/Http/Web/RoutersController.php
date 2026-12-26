<?php

namespace App\Modules\NusaNet\RouterOperations\Http\Web;

use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\RouterOperations\Application\Actions\ManageRouters;
use App\Modules\NusaNet\RouterOperations\Application\Queries\RoutersTable;
use App\Modules\NusaNet\RouterOperations\Domain\RouterAccessGateway;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;

class RoutersController
{
    public function index(Request $r, RoutersTable $table)
    {
        $ctx = app(RequestOperatorContext::class)->current;
        app(ManageRouters::class)->authorize($r->user(), $ctx, 'viewAny');
        $can = Gate::forUser($r->user())->allows('create', [Router::class, $ctx]);

        return Inertia::render('NusaNet/Routers/Index', ['table' => $table->for($r), 'options' => ($can || Gate::forUser($r->user())->allows('tenantCreate', [NetworkConnection::class, $ctx])) ? app(RouterAccessGateway::class)->options($ctx->operatorId) : [], 'canCreate' => $can, 'requestKey' => (string) Str::uuid()]);
    }

    public function store(Request $r, ManageRouters $a)
    {
        $a->create($r->user(), app(RequestOperatorContext::class)->current, $r->except('_token'));

        return to_route('tenant.routers.index', status: 303);
    }

    public function request(Request $r, string $id, ManageRouters $a)
    {
        $a->request($r->user(), app(RequestOperatorContext::class)->current, $id, $r->except('_token'));

        return to_route('tenant.routers.index', status: 303);
    }
}
