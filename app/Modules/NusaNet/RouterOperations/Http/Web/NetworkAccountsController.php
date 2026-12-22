<?php

namespace App\Modules\NusaNet\RouterOperations\Http\Web;

use App\Modules\NusaNet\CustomerService\Application\Queries\SubscriptionData;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\RouterOperations\Application\Actions\ManageNetworkAccounts;
use App\Modules\NusaNet\RouterOperations\Application\Queries\NetworkAccountsTable;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;

class NetworkAccountsController
{
    public function index(Request $request, NetworkAccountsTable $table)
    {
        $ctx = app(RequestOperatorContext::class)->current;
        Gate::forUser($request->user())->authorize('viewAny', [NetworkAccount::class, $ctx]);
        $match = Gate::forUser($request->user())->allows('match', [NetworkAccount::class, $ctx]);

        return Inertia::render('NusaNet/NetworkAccounts/Index', ['table' => $table->for($request), 'subscriptions' => $match ? app(SubscriptionData::class)->networkOptions($request->user(), $ctx) : [], 'requestKey' => (string) Str::uuid()]);
    }

    public function store(Request $request, ManageNetworkAccounts $action)
    {
        $action->match($request->user(), app(RequestOperatorContext::class)->current, $request->except('_token'));

        return to_route('tenant.network-accounts.index', status: 303);
    }

    public function transition(Request $request, string $id, ManageNetworkAccounts $action)
    {
        $action->transition($request->user(), app(RequestOperatorContext::class)->current, $id, $request->except('_token'));

        return to_route('tenant.network-accounts.index', status: 303);
    }
}
