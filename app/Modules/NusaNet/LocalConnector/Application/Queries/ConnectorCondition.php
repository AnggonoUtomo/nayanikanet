<?php

namespace App\Modules\NusaNet\LocalConnector\Application\Queries;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\NetworkConnection\Application\Queries\PairingProfiles;
use Illuminate\Support\Facades\DB;

class ConnectorCondition
{
    public const MINIMUM_VERSION = '0.2.0';

    public const PROTOCOL = 1;

    public const ONLINE_SECONDS = 90;

    public const OFFLINE_SECONDS = 300;

    public static function compatible(string $version, int $protocol): bool
    {
        return $protocol === self::PROTOCOL && preg_match('/^0\.[2345]\.(0|[1-9][0-9]*)$/D', $version) === 1;
    }

    public static function state(Connector $c): string
    {
        if ($c->revoked_at !== null || $c->status === 'REVOKED') {
            return 'REVOKED';
        }
        if ($c->last_seen_at === null) {
            return 'OFFLINE';
        }
        if (! self::compatible($c->version, $c->protocol_version)) {
            return 'INCOMPATIBLE_VERSION';
        }

        return $c->last_seen_at->lt(now()->subSeconds(self::OFFLINE_SECONDS)) ? 'OFFLINE' : ($c->last_seen_at->lt(now()->subSeconds(self::ONLINE_SECONDS)) ? 'STALE' : 'ONLINE');
    }

    public static function label(Connector $c): string
    {
        return match (self::state($c)) {
            'REVOKED' => 'Dicabut aksesnya',
            'INCOMPATIBLE_VERSION' => 'Versi tidak kompatibel',
            'ONLINE' => 'ONLINE · Sinyal mutakhir',
            'STALE' => 'STALE · Sinyal terlambat',
            default => $c->last_seen_at ? 'OFFLINE · Sinyal terputus' : 'Terpasang; belum ada sinyal',
        };
    }

    public static function allowsWrites(Connector $c): bool
    {
        return self::state($c) === 'ONLINE' && $c->health === 'READY';
    }

    /** Panggil di dalam transaksi peminjaman tugas mendatang; bukan endpoint eksekusi. */
    public function requireWritable(string $operator, string $profile, string $id): Connector
    {
        abort_unless(DB::transactionLevel() > 0 && app(ModuleAvailability::class)->active('nusanet.local-connector'), 409);
        $p = app(PairingProfiles::class)->lock($operator, $profile);
        $c = Connector::where('operator_id', $operator)->where('network_connection_id', $profile)->lockForUpdate()->findOrFail($id);
        abort_unless($p->status === 'ACTIVE' && self::allowsWrites($c), 409);

        return $c;
    }

    /** Kondisi dan penyaring memakai waktu pengamatan yang sama pada satu permintaan. */
    public static function sql(): string
    {
        return "CASE WHEN connectors.revoked_at IS NOT NULL OR connectors.status = 'REVOKED' THEN 'REVOKED' WHEN connectors.last_seen_at IS NULL THEN 'OFFLINE' WHEN connectors.protocol_version <> 1 OR connectors.version !~ '^0[.][2345][.](0|[1-9][0-9]*)$' THEN 'INCOMPATIBLE_VERSION' WHEN connectors.last_seen_at < ? THEN 'OFFLINE' WHEN connectors.last_seen_at < ? THEN 'STALE' ELSE 'ONLINE' END";
    }

    public static function bindings(): array
    {
        return [now()->subSeconds(self::OFFLINE_SECONDS)->toIso8601String(), now()->subSeconds(self::ONLINE_SECONDS)->toIso8601String()];
    }
}
