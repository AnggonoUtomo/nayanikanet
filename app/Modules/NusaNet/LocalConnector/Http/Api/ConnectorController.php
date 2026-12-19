<?php

namespace App\Modules\NusaNet\LocalConnector\Http\Api;

use App\Modules\NusaNet\LocalConnector\Application\Actions\PairInstallation;
use Illuminate\Http\Request;

class ConnectorController
{
    public function pair(Request $request, PairInstallation $action)
    {
        return response()->json($action->pair($request->json()->all()), 201, ['Cache-Control' => 'private, no-store']);
    }

    public function identity(Request $request, PairInstallation $action)
    {
        return response()->json($action->identity($request->json()->all(), $request->bearerToken() ?? ''), 200, ['Cache-Control' => 'private, no-store']);
    }
}
