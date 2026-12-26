<?php

namespace App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class NetworkConnection extends Model
{
    use HasUlids;

    protected $guarded = ['id'];

    protected $dateFormat = 'Y-m-d H:i:sP';

    public const MODES = ['local_connector' => 'Local Connector', 'secure_tunnel' => 'Secure Tunnel', 'direct_api_ssl' => 'Direct API-SSL'];

    public const STATUSES = ['DRAFT' => 'Draf', 'PENDING_REVIEW' => 'Menunggu pemeriksaan', 'REJECTED' => 'Ditolak', 'PROVISIONING' => 'Penyiapan', 'PAIRING' => 'Menunggu pemasangan', 'VERIFYING' => 'Menunggu verifikasi', 'ACTIVE' => 'Aktif', 'DEGRADED' => 'Menurun', 'OFFLINE' => 'Terputus', 'DISABLED' => 'Dinonaktifkan'];

    public const CHECKLISTS = ['local_connector' => ['tenant_identity', 'outbound_https', 'local_secret_storage', 'allowed_operations'], 'secure_tunnel' => ['tenant_identity', 'peer_identity', 'restricted_routes', 'routeros_compatibility'], 'direct_api_ssl' => ['tenant_identity', 'tls_required', 'source_allowlist', 'least_privilege']];

    public const CHECKS = ['local_connector' => ['identity_matches', 'read_only', 'transport_secure', 'installation_bound', 'credentials_local', 'allowed_operations'], 'secure_tunnel' => ['identity_matches', 'read_only', 'transport_secure', 'peer_matches', 'routes_restricted', 'routeros_supported'], 'direct_api_ssl' => ['identity_matches', 'read_only', 'transport_secure', 'tls_valid', 'source_allowlist', 'least_privilege']];

    protected function casts(): array
    {
        return ['requirements' => 'array', 'checklist' => 'array', 'revision' => 'integer', 'is_default' => 'boolean', 'verified_at' => 'immutable_datetime'];
    }

    public function verification()
    {
        return $this->belongsTo(ConnectionVerification::class, 'verification_id');
    }

    public function fingerprint(): string
    {
        $requirements = $this->requirements;
        $checklist = $this->checklist;
        ksort($requirements);
        ksort($checklist);

        $binding = $this->mode === 'secure_tunnel' ? TunnelProvision::where('operator_id', $this->operator_id)->where('network_connection_id', $this->id)->first()?->only('id', 'target_hash', 'binding_revision') : null;

        if ($this->mode === 'direct_api_ssl') {
            $binding = DirectProvision::where('operator_id', $this->operator_id)->where('network_connection_id', $this->id)->first()?->only('id', 'target_hash', 'binding_revision');
        }

        return hash('sha256', json_encode([$this->operator_id, $this->id, $this->mode, $requirements, $checklist, ...(in_array($this->mode, ['secure_tunnel', 'direct_api_ssl'], true) ? [$binding] : [])], JSON_THROW_ON_ERROR));
    }
}
