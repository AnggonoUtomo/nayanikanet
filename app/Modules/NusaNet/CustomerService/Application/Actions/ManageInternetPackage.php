<?php

namespace App\Modules\NusaNet\CustomerService\Application\Actions;

use App\Modules\NusaNet\CustomerService\Domain\CatalogInput;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\InternetPackage;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ManageInternetPackage
{
    public function create(User $actor, OperatorContext $ctx, array $input): InternetPackage
    {
        return DB::transaction(function () use ($actor, $ctx, $input) {
            $this->lock($actor, $ctx, 'create');
            $data = app(CatalogInput::class)->package($input);
            $this->unique($ctx, $data['code']);
            $package = InternetPackage::create(['operator_id' => $ctx->operatorId, ...$data]);
            app(RecordCatalogAudit::class)->execute($actor, 'package.created', $package);

            return $package;
        });
    }

    public function update(User $actor, OperatorContext $ctx, string $id, array $input): InternetPackage
    {
        return DB::transaction(function () use ($actor, $ctx, $id, $input) {
            $this->lock($actor, $ctx, 'update');
            $package = InternetPackage::where('operator_id', $ctx->operatorId)->lockForUpdate()->findOrFail($id);
            $data = app(CatalogInput::class)->package($input, true);
            if ((string) $data['revision'] !== (string) $package->revision) {
                throw ValidationException::withMessages(['revision' => 'Data paket berubah. Muat ulang sebelum menyimpan.']);
            }
            $this->unique($ctx, $data['code'], $id);
            unset($data['revision']);
            $package->fill($data);
            $changed = array_keys($package->getDirty());
            if ($changed) {
                $package->save();
                app(RecordCatalogAudit::class)->execute($actor, 'package.updated', $package, $changed);
            }

            return $package;
        });
    }

    private function lock(User $actor, OperatorContext $ctx, string $ability): void
    {
        Gate::forUser($actor)->authorize($ability, [InternetPackage::class, $ctx]);
        Operator::whereKey($ctx->operatorId)->lockForUpdate()->firstOrFail();
        Gate::forUser($actor)->authorize($ability, [InternetPackage::class, $ctx]);
    }

    private function unique(OperatorContext $ctx, string $code, ?string $except = null): void
    {
        if (InternetPackage::where('operator_id', $ctx->operatorId)->where('code', $code)->when($except, fn ($q) => $q->where('id', '!=', $except))->exists()) {
            throw ValidationException::withMessages(['code' => 'Kode paket sudah digunakan pada operator ini.']);
        }
    }
}
