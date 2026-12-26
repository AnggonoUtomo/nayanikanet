<?php

namespace App\Modules\NusaNet\NetworkConnection\Http\Web;

use App\Modules\NusaNet\NetworkConnection\Application\Actions\ConnectionSwitches;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use Illuminate\Http\Request;

class ConnectionSwitchController
{
    public function store(Request $request, string $router, ConnectionSwitches $action)
    {
        $s = $action->request($request->user(), app(RequestOperatorContext::class)->current, $router, $request->except('_token'));

        return to_route('tenant.network-connections.show', $s->to_binding['network_connection_id'], 303);
    }

    public function review(Request $request, string $switch, ConnectionSwitches $action)
    {
        $s = $action->review($request->user(), $switch, $request->except('_token'));

        return to_route('platform.network-connections.show', $s->to_binding['network_connection_id'], 303);
    }

    public function cancel(Request $request, string $switch, ConnectionSwitches $action)
    {
        $request->validate(['reason' => 'required|string|min:5|max:500']);
        $action->cancel($request->user(), app(RequestOperatorContext::class)->current, $switch, $request->string('reason')->toString());

        return back(303);
    }
}
