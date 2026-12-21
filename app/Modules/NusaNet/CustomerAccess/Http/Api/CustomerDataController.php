<?php

namespace App\Modules\NusaNet\CustomerAccess\Http\Api;

use App\Modules\NusaNet\Billing\Application\Queries\CustomerBillingData;
use App\Modules\NusaNet\CustomerAccess\Domain\CustomerAccessInput;
use App\Modules\NusaNet\CustomerService\Application\Queries\CustomerReadData;
use App\Modules\NusaNet\CustomerService\Domain\CustomerListInput;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Subscription;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class CustomerDataController
{
    public function me(Request $request, CustomerReadData $query)
    {
        CustomerAccessInput::only($request->all(), []);

        return response()->json(['data' => $query->profile($request->attributes->get('customer_read_scope'))]);
    }

    private function page(LengthAwarePaginator $page)
    {
        $page->appends(request()->query());

        return response()->json(['data' => $page->items(),
            'meta' => ['current_page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'last_page' => $page->lastPage()],
            'links' => ['first' => $page->url(1), 'last' => $page->url($page->lastPage()), 'prev' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()]]);
    }

    public function subscriptions(Request $request, CustomerReadData $query)
    {
        return $this->page($query->subscriptions($request->attributes->get('customer_read_scope'), CustomerListInput::validate($request->all(), array_keys(Subscription::STATUSES))));
    }

    public function subscription(Request $request, string $subscription, CustomerReadData $query)
    {
        CustomerAccessInput::only($request->all(), []);

        return response()->json(['data' => $query->subscription($request->attributes->get('customer_read_scope'), $subscription)]);
    }

    public function invoices(Request $request, CustomerBillingData $query)
    {
        return $this->page($query->invoices($request->attributes->get('customer_read_scope'), CustomerListInput::validate($request->all(), ['UNPAID', 'PARTIAL', 'PAID'], true)));
    }

    public function invoice(Request $request, string $invoice, CustomerBillingData $query)
    {
        CustomerAccessInput::only($request->all(), []);

        return response()->json(['data' => $query->invoice($request->attributes->get('customer_read_scope'), $invoice)]);
    }

    public function payments(Request $request, CustomerBillingData $query)
    {
        return $this->page($query->payments($request->attributes->get('customer_read_scope'), CustomerListInput::validate($request->all())));
    }

    public function payment(Request $request, string $payment, CustomerBillingData $query)
    {
        CustomerAccessInput::only($request->all(), []);

        return response()->json(['data' => $query->payment($request->attributes->get('customer_read_scope'), $payment)]);
    }
}
