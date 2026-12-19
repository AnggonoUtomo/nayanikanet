<?php

namespace App\Modules\NusaNet\LocalConnector\Infrastructure\Seeders;

use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageConnectorJobs;
use App\Modules\NusaNet\NetworkConnection\Application\Queries\PairingProfiles;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use Illuminate\Database\Seeder;

class ConnectorJobDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        foreach (Operator::whereIn('code', ['DEMO-NUSANET', 'PEMBANDING-NUSANET'])->get() as $op) {
            $p = collect(app(PairingProfiles::class)->options($op->id))->firstWhere('name', 'Contoh pemasangan Connector');
            $owner = OperatorMembership::activeOwners($op->id)->with('user')->first()?->user;
            if (! $p || ! $owner) {
                continue;
            }
            app(ManageConnectorJobs::class)->example($op->id, $p['id'], $owner);
        }
    }
}
