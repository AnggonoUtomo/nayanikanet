<?php

namespace App\Modules\NusaNet\CustomerService\Application\Queries;

use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\InternetPackage;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PackagePriceSnapshot
{
    public function for(User $actor, OperatorContext $ctx, string $id): array
    {
        Gate::forUser($actor)->authorize('viewAny', [InternetPackage::class, $ctx]);
        $package = InternetPackage::where('operator_id', $ctx->operatorId)->findOrFail($id);
        if (! $package->active) {
            throw ValidationException::withMessages(['package_id' => 'Paket nonaktif tidak dapat dipilih untuk layanan baru.']);
        }

        return ['package_id' => $package->id, ...$package->only('code', 'name', 'speed_label', 'monthly_price')];
    }
}
