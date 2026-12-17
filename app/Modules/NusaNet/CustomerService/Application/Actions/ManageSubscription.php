<?php

namespace App\Modules\NusaNet\CustomerService\Application\Actions;

use App\Modules\NusaNet\CustomerService\Application\Queries\PackagePriceSnapshot;
use App\Modules\NusaNet\CustomerService\Domain\SubscriptionInput;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\ServiceLocation;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Subscription;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ManageSubscription
{
    private function lock(User $actor, OperatorContext $ctx, string $ability): void
    {
        Gate::forUser($actor)->authorize($ability, [Subscription::class, $ctx]);
        Operator::whereKey($ctx->operatorId)->lockForUpdate()->firstOrFail();
        Gate::forUser($actor)->authorize($ability, [Subscription::class, $ctx]);
    }

    public function create(User $actor, OperatorContext $ctx, array $input): Subscription
    {
        return DB::transaction(function () use ($actor, $ctx, $input) {
            $this->lock($actor, $ctx, 'create');
            $data = app(SubscriptionInput::class)->details($input);
            $existing = Subscription::where('operator_id', $ctx->operatorId)->where('request_key', $data['request_key'])->first();
            if ($existing) {
                foreach (['customer_id', 'location_id', 'package_id', 'billing_start_at'] as $key) {
                    $value = $key === 'billing_start_at' ? $existing->billing_start_at->format('Y-m-d') : $existing->{$key};
                    if ($value !== $data[$key]) {
                        throw ValidationException::withMessages(['request_key' => 'Kunci permintaan sudah dipakai untuk data lain. Muat ulang sebelum mencoba kembali.']);
                    }
                }

                return $existing;
            }
            $this->customer($ctx, $data['customer_id']);
            $this->location($ctx, $data['customer_id'], $data['location_id']);
            $snapshot = $this->snapshot($actor, $ctx, $data['package_id']);
            $service = Subscription::create(['operator_id' => $ctx->operatorId, ...$data, ...$snapshot, 'status' => 'PENDING']);
            app(RecordCatalogAudit::class)->execute($actor, 'subscription.created', $service);

            return $service;
        });
    }

    public function update(User $actor, OperatorContext $ctx, string $id, array $input): Subscription
    {
        return DB::transaction(function () use ($actor, $ctx, $id, $input) {
            $this->lock($actor, $ctx, 'update');
            $service = Subscription::where('operator_id', $ctx->operatorId)->lockForUpdate()->findOrFail($id);
            $data = app(SubscriptionInput::class)->details($input, true);
            $this->revision($service, $data['revision']);
            if ($service->status !== 'PENDING') {
                throw ValidationException::withMessages(['form' => 'Data awal hanya dapat diperbaiki selama layanan Tertunda.']);
            }
            $this->customer($ctx, $service->customer_id);
            $this->location($ctx, $service->customer_id, $data['location_id']);
            if ($data['package_id'] !== $service->package_id) {
                $data = [...$data, ...$this->snapshot($actor, $ctx, $data['package_id'])];
            }
            unset($data['revision']);
            $service->fill($data);
            $changed = array_keys($service->getDirty());
            if ($changed) {
                $service->save();
                app(RecordCatalogAudit::class)->execute($actor, 'subscription.updated', $service, $changed);
            }

            return $service;
        });
    }

    public function changeStatus(User $actor, OperatorContext $ctx, string $id, array $input): Subscription
    {
        return DB::transaction(function () use ($actor, $ctx, $id, $input) {
            $this->lock($actor, $ctx, 'changeStatus');
            $service = Subscription::where('operator_id', $ctx->operatorId)->lockForUpdate()->findOrFail($id);
            $data = app(SubscriptionInput::class)->transition($input);
            $this->revision($service, $data['revision']);
            if (! in_array($data['status'], Subscription::TRANSITIONS[$service->status], true)) {
                throw ValidationException::withMessages(['status' => 'Perpindahan status tidak diizinkan. Layanan yang diakhiri tidak dapat dibuka kembali.']);
            }
            if ($data['status'] === 'ACTIVE') {
                $this->customer($ctx, $service->customer_id);
            }
            $before = $service->status;
            $service->fill(['status' => $data['status'], 'status_reason' => $data['reason']])->save();
            app(RecordCatalogAudit::class)->execute($actor, 'subscription.status_changed', $service, ['status'], ['from_status' => $before, 'to_status' => $data['status']]);

            return $service;
        });
    }

    private function customer(OperatorContext $ctx, string $id): void
    {
        if (! Customer::where('operator_id', $ctx->operatorId)->where('status', 'ACTIVE')->whereKey($id)->exists()) {
            throw ValidationException::withMessages(['customer_id' => 'Pelanggan harus aktif dan berasal dari operator ini.']);
        }
    }

    private function location(OperatorContext $ctx, string $customer, string $id): void
    {
        if (! ServiceLocation::where('operator_id', $ctx->operatorId)->where('customer_id', $customer)->whereKey($id)->exists()) {
            throw ValidationException::withMessages(['location_id' => 'Lokasi harus tersedia dan milik pelanggan pada operator ini.']);
        }
    }

    private function snapshot(User $actor, OperatorContext $ctx, string $id): array
    {
        try {
            $snapshot = app(PackagePriceSnapshot::class)->for($actor, $ctx, $id);
        } catch (ModelNotFoundException) {
            throw ValidationException::withMessages(['package_id' => 'Paket tidak tersedia pada operator ini.']);
        }

        return ['package_code' => $snapshot['code'], 'package_name' => $snapshot['name'], 'speed_label' => $snapshot['speed_label'], 'monthly_price' => $snapshot['monthly_price']];
    }

    private function revision(Subscription $service, mixed $revision): void
    {
        if ((string) $revision !== (string) $service->revision) {
            throw ValidationException::withMessages(['revision' => 'Data layanan berubah. Muat ulang sebelum mencoba kembali.']);
        }
    }
}
