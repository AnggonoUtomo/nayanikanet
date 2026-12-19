<?php

namespace App\Modules\NusaNet\LocalConnector\Infrastructure\Seeders;

use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageInstallations;
use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConnectorDemoSeeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }
        $system = User::role('super-system')->firstOrFail();
        foreach (['DEMO-NUSANET', 'PEMBANDING-NUSANET'] as $code) {
            $op = Operator::where('code', $code)->first();
            if (! $op) {
                continue;
            }
            $owner = OperatorMembership::activeOwners($op->id)->with('user')->firstOrFail()->user;
            $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
            $p = NetworkConnection::where('operator_id', $op->id)->where('name', 'Contoh pemasangan Connector')->first();
            if (! $p) {
                $p = app(ManageConnections::class)->create($owner, $ctx, ['name' => 'Contoh pemasangan Connector', 'mode' => 'local_connector', 'requirements' => [], 'request_key' => (string) Str::uuid()]);
                foreach (['submit', 'approve', 'prepare'] as $step) {
                    $p = app(ManageConnections::class)->transition($step === 'submit' ? $owner : $system, $step === 'submit' ? $ctx : null, $p->id, ['action' => $step, 'revision' => $p->revision, 'reason' => 'Profil contoh pemasangan VS-016', 'request_key' => (string) Str::uuid(), ...($step === 'prepare' ? ['checklist' => array_fill_keys(NetworkConnection::CHECKLISTS['local_connector'], true)] : [])]);
                }
            }
            if (! DB::table('connector_pairing_tokens')->where('network_connection_id', $p->id)->exists()) {
                $t = app(ManageInstallations::class)->issue($owner, $ctx, ['connection_id' => $p->id, 'revision' => $p->revision, 'name' => 'Contoh token kedaluwarsa', 'reason' => 'Contoh aman tanpa kredensial aktif', 'request_key' => (string) Str::uuid()]);
                DB::table('connector_pairing_tokens')->where('id', $t['id'])->update(['expires_at' => now()->subMinute()->toIso8601String()]);
            }
        }
    }
}
