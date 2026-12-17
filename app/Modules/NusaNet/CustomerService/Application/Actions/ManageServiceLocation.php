<?php

namespace App\Modules\NusaNet\CustomerService\Application\Actions;

use App\Modules\NusaNet\CustomerService\Application\Queries\CatalogReferences;
use App\Modules\NusaNet\CustomerService\Domain\CatalogInput;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\ServiceLocation;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ManageServiceLocation
{
    private function lock(User $actor, OperatorContext $ctx, string $customerId, string $ability): Customer
    {
        Gate::forUser($actor)->authorize($ability, [ServiceLocation::class, $ctx]);
        Operator::whereKey($ctx->operatorId)->lockForUpdate()->firstOrFail();
        Gate::forUser($actor)->authorize($ability, [ServiceLocation::class, $ctx]);

        return Customer::where('operator_id', $ctx->operatorId)->lockForUpdate()->findOrFail($customerId);
    }

    private function editable(Customer $customer): void
    {
        if ($customer->status !== 'ACTIVE') {
            throw ValidationException::withMessages(['form' => 'Aktifkan pelanggan sebelum menambah atau mengubah lokasi.']);
        }
    }

    public function create(User $actor, OperatorContext $ctx, string $customerId, array $input): ServiceLocation
    {
        return DB::transaction(function () use ($actor, $ctx, $customerId, $input) {
            $customer = $this->lock($actor, $ctx, $customerId, 'create');
            $this->editable($customer);
            $data = app(CatalogInput::class)->location($input);
            $location = ServiceLocation::create(['operator_id' => $ctx->operatorId, 'customer_id' => $customer->id, ...$data]);
            app(RecordCatalogAudit::class)->execute($actor, 'location.created', $location);

            return $location;
        });
    }

    public function update(User $actor, OperatorContext $ctx, string $customerId, string $id, array $input): ServiceLocation
    {
        return DB::transaction(function () use ($actor, $ctx, $customerId, $id, $input) {
            $customer = $this->lock($actor, $ctx, $customerId, 'update');
            $this->editable($customer);
            $location = ServiceLocation::where('operator_id', $ctx->operatorId)->where('customer_id', $customer->id)->lockForUpdate()->findOrFail($id);
            $data = app(CatalogInput::class)->location($input, true);
            $this->revision($location, $data['revision']);
            unset($data['revision']);
            $location->fill($data);
            $changed = array_keys($location->getDirty());
            if ($changed) {
                $location->save();
                app(RecordCatalogAudit::class)->execute($actor, 'location.updated', $location, $changed);
            }

            return $location;
        });
    }

    public function delete(User $actor, OperatorContext $ctx, string $customerId, string $id, array $input): void
    {
        DB::transaction(function () use ($actor, $ctx, $customerId, $id, $input) {
            $this->lock($actor, $ctx, $customerId, 'delete');
            $location = ServiceLocation::where('operator_id', $ctx->operatorId)->where('customer_id', $customerId)->lockForUpdate()->findOrFail($id);
            if (array_diff(array_keys($input), ['revision', 'confirmation']) || ! filter_var($input['confirmation'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                throw ValidationException::withMessages(['confirmation' => 'Konfirmasi penghapusan lokasi diperlukan.']);
            }
            $this->revision($location, $input['revision'] ?? null);
            if (app(CatalogReferences::class)->locationInUse($location)) {
                throw ValidationException::withMessages(['location' => 'Lokasi mempunyai riwayat layanan dan tidak dapat dihapus.']);
            }
            $location->delete();
            app(RecordCatalogAudit::class)->execute($actor, 'location.deleted', $location);
        });
    }

    private function revision(ServiceLocation $location, mixed $revision): void
    {
        if ((string) $revision !== (string) $location->revision) {
            throw ValidationException::withMessages(['revision' => 'Data lokasi berubah. Muat ulang sebelum menyimpan.']);
        }
    }
}
