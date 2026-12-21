<?php

namespace App\Modules\NusaNet\CustomerAccess\Http\Web;

use App\Modules\NusaNet\CustomerAccess\Application\Actions\ManageCustomerAccess;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use Illuminate\Http\Request;

class CustomerAccessController
{
    public function store(Request $request, string $customer, ManageCustomerAccess $action)
    {
        $input = $request->except('_token', '_method');
        // Bersihkan sebelum validasi/otorisasi dapat menghasilkan redirect dengan old input.
        $request->replace([]);
        $action->execute($request->user(), app(RequestOperatorContext::class)->current, $customer, $input);

        return to_route('tenant.customers.show', $customer, 303);
    }
}
