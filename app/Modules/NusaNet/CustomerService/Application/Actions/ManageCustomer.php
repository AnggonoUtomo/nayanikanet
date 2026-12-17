<?php

namespace App\Modules\NusaNet\CustomerService\Application\Actions;

use App\Modules\NusaNet\CustomerService\Application\Queries\CustomerReferences;
use App\Modules\NusaNet\CustomerService\Domain\CustomerInput;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ManageCustomer
{
    public function lock(User $actor, OperatorContext $context, string $ability): void
    {
        Gate::forUser($actor)->authorize($ability, [Customer::class, $context]);
        Operator::whereKey($context->operatorId)->lockForUpdate()->firstOrFail();
        Gate::forUser($actor)->authorize($ability, [Customer::class, $context]);
    }

    public function create(User $actor, OperatorContext $context, array $input): Customer
    {
        return DB::transaction(function () use ($actor, $context, $input) {
            $this->lock($actor, $context, 'create');
            $data = app(CustomerInput::class)->validate($input);
            $this->unique($context, $data['number']);
            $customer = Customer::create(['operator_id' => $context->operatorId, 'customer_number' => $data['number'], ...array_diff_key($data, ['number' => true])]);
            app(RecordCustomerAudit::class)->execute($actor, $context->operatorId, 'customer.created', $customer);

            return $customer;
        });
    }

    public function update(User $actor, OperatorContext $context, string $id, array $input): Customer
    {
        return DB::transaction(function () use ($actor, $context, $id, $input) {
            $this->lock($actor, $context, 'update');
            $customer = Customer::where('operator_id', $context->operatorId)->lockForUpdate()->findOrFail($id);
            $data = app(CustomerInput::class)->validate($input, true);
            $this->revision($customer, $data['revision']);
            $this->unique($context, $data['number'], $id);
            if ($data['status'] === 'ARCHIVED' && $customer->status !== 'ARCHIVED' && app(CustomerReferences::class)->active($customer)) {
                throw ValidationException::withMessages(['status' => 'Pelanggan masih mempunyai layanan yang belum diakhiri. Akhiri layanan terlebih dahulu.']);
            }
            $customer->fill(['customer_number' => $data['number'], ...array_diff_key($data, ['number' => true, 'revision' => true])]);
            $changed = array_keys($customer->getDirty());
            if ($changed) {
                $customer->save();
                app(RecordCustomerAudit::class)->execute($actor, $context->operatorId, 'customer.updated', $customer, ['changed_fields' => $changed]);
            }

            return $customer;
        });
    }

    public function delete(User $actor, OperatorContext $context, string $id, array $input): void
    {
        DB::transaction(function () use ($actor, $context, $id, $input) {
            $this->lock($actor, $context, 'delete');
            $customer = Customer::where('operator_id', $context->operatorId)->lockForUpdate()->findOrFail($id);
            if (array_diff(array_keys($input), ['revision', 'confirmation']) || ! filter_var($input['confirmation'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                throw ValidationException::withMessages(['confirmation' => 'Konfirmasi penghapusan pelanggan diperlukan.']);
            }
            $this->revision($customer, $input['revision'] ?? null);
            if (app(CustomerReferences::class)->any($customer)) {
                throw ValidationException::withMessages(['customer' => 'Pelanggan mempunyai riwayat layanan, lokasi atau tagihan. Gunakan arsip setelah layanan aktif selesai.']);
            }
            $customer->delete();
            app(RecordCustomerAudit::class)->execute($actor, $context->operatorId, 'customer.deleted', $customer);
        });
    }

    private function revision(Customer $customer, mixed $revision): void
    {
        if (! is_numeric($revision) || (string) $customer->revision !== (string) $revision) {
            throw ValidationException::withMessages(['revision' => 'Data pelanggan berubah. Muat ulang sebelum menyimpan.']);
        }
    }

    private function unique(OperatorContext $context, string $number, ?string $except = null): void
    {
        if (Customer::withTrashed()->where('operator_id', $context->operatorId)->where('customer_number', $number)->when($except, fn ($q) => $q->where('id', '!=', $except))->exists()) {
            throw ValidationException::withMessages(['number' => 'Nomor pelanggan sudah digunakan pada operator ini, termasuk data terhapus.']);
        }
    }
}
