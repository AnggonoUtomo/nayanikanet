<?php

namespace App\Modules\NusaNet\ReportingOperations\Application\Queries;

use App\Modules\NusaNet\Billing\Application\Queries\InvoicesTable;
use App\Modules\NusaNet\Billing\Application\Queries\PaymentsTable;
use App\Modules\NusaNet\CustomerService\Application\Queries\CustomersTable;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\ReportingOperations\Policies\OperationsPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;

class TenantExportSource
{
    public function supports(string $table): bool
    {
        return (bool) preg_match('/^tenant\.(customers|invoices|payments)\.[0-9A-HJKMNP-TV-Z]{26}$/iD', $table);
    }

    public function authorize(User $actor, string $table): void
    {
        abort_unless($this->supports($table), 404);
        $operator = substr($table, strrpos($table, '.') + 1);
        $ctx = app(ResolveOperatorContext::class)->resolve($actor, $operator);
        $requestContext = app(RequestOperatorContext::class);
        // Antrean memakai operator tetap dari table_id, permintaan Web harus cocok konteks aktif.
        if (request()->hasSession()) {
            abort_unless(request()->session()->get('current_operator_id') === $operator, 403);
        }
        Gate::forUser($actor)->authorize('export', [OperationsPolicy::class, $ctx]);
        $requestContext->current = $ctx;
    }

    public function source(string $table): CustomersTable|InvoicesTable|PaymentsTable
    {
        return match (explode('.', $table)[1]) {
            'customers' => app(CustomersTable::class), 'invoices' => app(InvoicesTable::class), 'payments' => app(PaymentsTable::class), default => abort(404),
        };
    }

    public function row(string $table, $model): array
    {
        // Daftar kolom akhir tetap berasal dari TableDefinition, bukan seluruh atribut model.
        $data = $model->getAttributes();
        $data['customer_name'] = $model->snapshot['customer_name'] ?? $model->receipt_snapshot['customer_name'] ?? '';
        $data['invoice_number'] = $model->receipt_snapshot['invoice_number'] ?? '';
        if (isset($data['status'])) {
            $data['status'] = ['ACTIVE' => 'Aktif', 'ARCHIVED' => 'Diarsipkan', 'DRAFT' => 'Draf', 'VOID' => 'Dibatalkan', 'VOIDED' => 'Dibatalkan', 'CONFIRMED' => 'Terkonfirmasi', 'UNPAID' => 'Belum lunas', 'PARTIAL' => 'Sebagian', 'PAID' => 'Lunas'][$data['status']] ?? $data['status'];
        }
        if (isset($data['method'])) {
            $data['method'] = ['cash' => 'Tunai', 'transfer' => 'Transfer', 'other' => 'Lainnya'][$data['method']] ?? $data['method'];
        }
        foreach (['amount', 'total', 'outstanding'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = 'Rp '.number_format((int) $data[$key], 0, ',', '.');
            }
        }
        foreach (['period', 'paid_at', 'due_at'] as $key) {
            if (! empty($data[$key])) {
                $data[$key] = CarbonImmutable::parse($data[$key])->locale('id')->translatedFormat($key === 'period' ? 'F Y' : 'd F Y');
            }
        }

        return $data;
    }
}
