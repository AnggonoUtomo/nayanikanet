<?php

namespace App\Modules\NusaNet\NetworkConnection\Infrastructure\Seeders;

use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ConnectionDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \LogicException('Profil contoh hanya untuk lokal atau pengujian.');
        }
        foreach (['DEMO-NUSANET', 'PEMBANDING-NUSANET'] as $code) {
            $op = Operator::where('code', $code)->where('status', 'ACTIVE')->first();
            $owner = $op ? OperatorMembership::activeOwners($op->id)->with('user')->first()?->user : null;
            if (! $owner) {
                continue;
            }
            $ctx = app(ResolveOperatorContext::class)->resolve($owner, $op->id);
            foreach ($code === 'DEMO-NUSANET' ? array_keys(NetworkConnection::MODES) : ['local_connector'] as $mode) {
                $name = 'Contoh '.NetworkConnection::MODES[$mode];
                if (NetworkConnection::where('operator_id', $op->id)->where('name', $name)->exists()) {
                    continue;
                }
                $p = app(ManageConnections::class)->create($owner, $ctx, ['name' => $name, 'mode' => $mode, 'requirements' => match ($mode) {
                    'secure_tunnel' => ['peer_identity' => 'peer-contoh-rw'],'direct_api_ssl' => ['host' => 'router.example.net', 'port' => 8729, 'source_cidrs' => ['203.0.113.10/32']],default => []
                }, 'request_key' => (string) Str::uuid()]);
                if ($code === 'PEMBANDING-NUSANET') {
                    app(ManageConnections::class)->transition($owner, $ctx, $p->id, ['action' => 'submit', 'revision' => $p->revision, 'reason' => 'Pengajuan contoh lokal, bukan koneksi perangkat nyata.', 'request_key' => (string) Str::uuid()]);
                }
            }
        }
    }
}
