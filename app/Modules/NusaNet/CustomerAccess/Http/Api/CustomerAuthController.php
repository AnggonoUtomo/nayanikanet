<?php

namespace App\Modules\NusaNet\CustomerAccess\Http\Api;

use App\Modules\NusaNet\CustomerAccess\Application\Actions\CustomerAuthentication;
use App\Modules\NusaNet\CustomerAccess\Domain\CustomerAccessInput;
use Illuminate\Http\Request;

class CustomerAuthController
{
    public function login(Request $request, CustomerAuthentication $action)
    {
        return response()->json(['data' => $action->login($request->json()->all())]);
    }

    public function logout(Request $request, CustomerAuthentication $action)
    {
        CustomerAccessInput::only($request->all(), []);
        $action->logout($request->user(), $request->user()->currentAccessToken());

        return response()->noContent();
    }

    public function password(Request $request, CustomerAuthentication $action)
    {
        $action->password($request->user(), $request->user()->currentAccessToken(), $request->json()->all());

        return response()->noContent();
    }
}
